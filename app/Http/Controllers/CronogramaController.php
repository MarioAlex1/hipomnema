<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Services\DiagnosticoService;
use App\Services\CronogramaService;
use App\Enums\EstadoDominio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CronogramaController extends Controller
{
    public function index(Request $request, DiagnosticoService $diagnostico, CronogramaService $cronograma): View
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $disciplinaId = $request->integer('disciplina_id') ?: null;
        $nos = Conhecimento::folhas()->with('pai.pai.pai', 'questoes', 'erros')->get();
        if ($disciplinaId) {
            $disciplina = Conhecimento::with('filhos.filhos.filhos')->find($disciplinaId);
            if ($disciplina) {
                $ids = $disciplina->nosFolhaDescendentes()->pluck('id');
                $nos = $nos->whereIn('id', $ids)->values();
            }
        }

        $itens = $objetivo?->itens()->whereIn('conhecimento_id', $nos->pluck('id'))->get()->keyBy('conhecimento_id') ?? collect();
        $periodos = ['Hoje' => [], 'Amanhã' => [], 'Próximos 7 dias' => [], 'Futuro' => []];
        $atrasadas = [];
        $porDia = [];
        $rotinaSemanal = $cronograma->rotinaSemanal();
        foreach ($nos as $no) {
            $item = $itens->get($no->id);
            if ($item?->data_planejada && $no->estado_dominio === EstadoDominio::NAO_INICIADO) $this->addEntry($porDia, $periodos, ['tipo' => 'Conteúdo Novo', 'data' => $item->data_planejada, 'obj' => $no, 'saude' => $diagnostico->scoreSaude($no, $objetivo)]);
            if ($no->proxima_revisao && $no->estado_dominio !== EstadoDominio::NAO_INICIADO) {
                if ($no->proxima_revisao->lt(today())) {
                    $atrasadas[] = ['tipo' => 'Revisão Atrasada', 'data' => $no->proxima_revisao, 'obj' => $no, 'saude' => $diagnostico->scoreSaude($no, $objetivo)];
                } else {
                    $dataRevisao = $cronograma->diaEstaLivre($no->proxima_revisao, $rotinaSemanal)
                        ? ($cronograma->proximoDiaDeEstudo($no->proxima_revisao, $rotinaSemanal) ?? $no->proxima_revisao)
                        : $no->proxima_revisao;
                    $this->addEntry($porDia, $periodos, ['tipo' => 'Revisão Espaçada', 'data' => $dataRevisao, 'obj' => $no, 'saude' => $diagnostico->scoreSaude($no, $objetivo)]);
                }
            }
        }
        foreach ($periodos as &$lista) usort($lista, fn ($a, $b) => $a['data']->getTimestamp() <=> $b['data']->getTimestamp());
        unset($lista);
        return view('cronograma.index', [
            'objetivo' => $objetivo,
            'resumo' => $diagnostico->resumoDashboard($objetivo),
            'topicos' => Conhecimento::folhas()->with('pai')->orderBy('titulo')->get(),
            'bancas' => Banca::orderBy('nome')->get(),
            'causasErro' => CausaErro::cases(),
            'periodos' => $periodos,
            'disciplinas' => Conhecimento::whereNull('parent_id')->orderBy('titulo')->get(),
            'disciplinaId' => $disciplinaId,
            'porDia' => collect($porDia)->sortKeys(),
            'atrasadas' => collect($atrasadas)->sortBy('data')->values(),
            'rotinaSemanal' => $rotinaSemanal,
        ]);
    }

    private function addEntry(array &$porDia, array &$periodos, array $entrada): void
    {
        $chave = $entrada['data']->toDateString();
        $porDia[$chave][] = $entrada;
        $dias = today()->diffInDays($entrada['data']->copy()->startOfDay(), false);
        $grupo = $dias === 0 ? 'Hoje' : ($dias === 1 ? 'Amanhã' : ($dias >= 2 && $dias <= 7 ? 'Próximos 7 dias' : 'Futuro'));
        $periodos[$grupo][] = $entrada;
    }

    public function atualizarObjetivo(Request $request, CronogramaService $cronograma): RedirectResponse
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $dados = $request->validate([
            'data_prova' => ['required', 'date'],
            'dias_margem_revisao_final' => ['required', 'integer', 'min:0', 'max:90'],
            'modo_carga' => ['nullable', 'in:dia_livre,dia_trabalho'],
            'estrategia' => ['nullable', 'in:equilibrada,alternar_disciplinas'],
        ]);
        $objetivo->update($dados);
        $modoCarga = $dados['modo_carga'] ?? session('modo_carga_diaria', 'dia_livre');
        $estrategia = $dados['estrategia'] ?? 'equilibrada';
        $resultado = $estrategia === 'alternar_disciplinas'
            ? $cronograma->redistribuirNovos($objetivo, $modoCarga)
            : $cronograma->rebalancearAgenda($objetivo, null, $modoCarga === 'dia_trabalho' ? 2 : 4);
        return back()->with('sucesso', "Data salva. {$resultado['atualizados']} tópicos novos redistribuídos.");
    }

    public function redistribuir(Request $request, CronogramaService $cronograma): RedirectResponse
    {
        $objetivo = Objetivo::where('ativo', true)->firstOrFail();
        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        $estrategia = $request->validate([
            'estrategia' => ['nullable', 'in:equilibrada,alternar_disciplinas'],
        ])['estrategia'] ?? 'equilibrada';
        $resultado = $estrategia === 'alternar_disciplinas'
            ? $cronograma->redistribuirNovos($objetivo, $modoCarga)
            : $cronograma->rebalancearAgenda($objetivo, null, $modoCarga === 'dia_trabalho' ? 2 : 4);
        return back()->with('sucesso', "{$resultado['atualizados']} tópicos novos redistribuídos até {$resultado['fim']}.");
    }

    public function atualizarRotina(Request $request, CronogramaService $cronograma): RedirectResponse
    {
        $dados = $request->validate([
            'dias'       => ['required', 'array'],
            'dias.*'     => ['required', 'in:novo_e_revisao,somente_revisao,dia_livre'],
            'estrategia' => ['nullable', 'in:equilibrada,alternar_disciplinas'],
        ]);

        $cronograma->salvarRotinaSemanal($dados['dias']);

        $objetivo = Objetivo::where('ativo', true)->first();
        if (! $objetivo) {
            return back()->with('sucesso', 'Rotina semanal atualizada.');
        }

        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        $estrategia = $dados['estrategia'] ?? 'equilibrada';
        $resultado = $estrategia === 'alternar_disciplinas'
            ? $cronograma->redistribuirNovos($objetivo, $modoCarga)
            : $cronograma->rebalancearAgenda($objetivo, null, $modoCarga === 'dia_trabalho' ? 2 : 4);

        return back()->with('sucesso', "Rotina semanal salva! {$resultado['atualizados']} tópicos novos redistribuídos.");
    }
}
