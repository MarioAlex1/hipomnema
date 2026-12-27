<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\EstadoDominio;
use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Configuracao;
use App\Models\Objetivo;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\CicloService;
use App\Services\CronogramaService;
use App\Services\DiagnosticoService;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DiagnosticoService $diagnostico, CicloService $ciclo, CronogramaService $cronograma): View
    {
        $modoQuery = $request->string('modo_carga')->toString();
        if (in_array($modoQuery, ['dia_livre', 'dia_trabalho'], true)) {
            session(['modo_carga_diaria' => $modoQuery]);
        }

        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        if (! in_array($modoCarga, ['dia_livre', 'dia_trabalho'], true)) {
            $modoCarga = 'dia_livre';
        }

        $limiteRevisoes = $diagnostico->limiteRevisoes($modoCarga);

        $objetivo = Objetivo::with(['banca', 'cicloBlocos.conhecimento.pai'])
            ->where('ativo', true)
            ->first();

        if ($objetivo) {
            $ciclo->reconciliarBlocosComQuestoesRespondidas($objetivo);
            $objetivo->unsetRelation('cicloBlocos');
            $objetivo->load('cicloBlocos.conhecimento.pai');
        }

        $resumo     = $diagnostico->resumoDashboard($objetivo, $modoCarga);
        $metricas = $diagnostico->metricasEdital($objetivo);
        $blocoAtual = $objetivo ? $ciclo->blocoAtual($objetivo) : null;
        $backlogTotal = (int) ($resumo['revisoes_vencidas'] ?? $resumo['revisoes_hoje']);
        $diasParaZerar = $backlogTotal > 0 ? (int) ceil($backlogTotal / $limiteRevisoes) : 0;

        // Percentuais para a barra de cobertura do edital (RN07: apenas nós-folha)
        $contagensPorEstado = Conhecimento::folhas()
            ->toBase()
            ->selectRaw('estado_dominio, COUNT(*) as total')
            ->groupBy('estado_dominio')
            ->pluck('total', 'estado_dominio');

        $totalTopicos = (int) $contagensPorEstado->sum();
        $cobertura = [];
        foreach (EstadoDominio::cases() as $estado) {
            $qtd = (int) ($contagensPorEstado[$estado->value] ?? 0);
            $cobertura[$estado->value] = [
                'label'   => $estado->label(),
                'qtd'     => $qtd,
                'pct'     => $totalTopicos > 0 ? (int) round(($qtd / $totalTopicos) * 100) : 0,
                'largura' => $totalTopicos > 0 ? round(($qtd / $totalTopicos) * 100, 2) : 0.0,
            ];
        }

        $rotinaSemanal = $cronograma->rotinaSemanal();
        $hojeDiaLivre = $cronograma->diaEstaLivre(today(), $rotinaSemanal);
        $revisoesPendentes = $hojeDiaLivre
            ? collect()
            : $diagnostico->revisoesPendentes($objetivo, $limiteRevisoes, $modoCarga);
        $adiados = session('adiados_' . today()->toDateString(), []);
        if ($adiados !== []) {
            $partes = $revisoesPendentes->partition(fn ($topico) => ! in_array($topico->id, $adiados, true));
            $revisoesPendentes = $partes[0]->concat($partes[1])->values();
        }

        $hojeSomenteRevisao = ! $hojeDiaLivre && ! $cronograma->diaPermiteConteudoNovo(today(), $rotinaSemanal);
        $metasHoje = ($objetivo && $modoCarga !== 'dia_trabalho' && ! $hojeSomenteRevisao && ! $hojeDiaLivre)
            ? $objetivo->itens()
                ->with('conhecimento.pai')
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->when($adiados !== [], fn ($q) => $q->whereNotIn('conhecimento_id', $adiados))
                ->orderBy('data_planejada')
                ->limit(4)
                ->get()
            : collect();

        $itensCiclo = $objetivo && $objetivo->cicloBlocos->isNotEmpty()
            ? $objetivo->itens()
                ->whereIn('conhecimento_id', $objetivo->cicloBlocos->pluck('conhecimento_id'))
                ->get()
                ->keyBy('conhecimento_id')
            : collect();

        // Linha do tempo da semana (-2d, Ontem, Hoje, Amanhã, +3d)
        $hoje = today();
        $inicioSemana = $hoje->copy()->subDays(2);
        $fimSemana = $hoje->copy()->addDays(4);

        $minutosPorDia = SessaoPratica::toBase()
            ->whereBetween('data_pratica', [$inicioSemana->toDateString(), $fimSemana->toDateString()])
            ->selectRaw('data_pratica, SUM(minutos_liquidos) as total')
            ->groupBy('data_pratica')
            ->pluck('total', 'data_pratica')
            ->mapWithKeys(fn ($val, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $val]);

        $itensSemana = $objetivo
            ? $objetivo->itens()
                ->with('conhecimento')
                ->whereBetween('data_planejada', [$inicioSemana->toDateString(), $fimSemana->toDateString()])
                ->get()
                ->groupBy(fn ($item) => $item->data_planejada?->toDateString())
            : collect();

        $revisoesPorDia = Conhecimento::folhas()
            ->whereNotNull('proxima_revisao')
            ->where('estado_dominio', '!=', EstadoDominio::NAO_INICIADO)
            ->whereBetween('proxima_revisao', [$hoje->toDateString(), $fimSemana->toDateString()])
            ->toBase()
            ->selectRaw('proxima_revisao, COUNT(*) as total')
            ->groupBy('proxima_revisao')
            ->pluck('total', 'proxima_revisao')
            ->mapWithKeys(fn ($qtd, $dt) => [Carbon::parse((string) $dt)->toDateString() => (int) $qtd]);

        $semanaDias = [];
        for ($i = -2; $i <= 4; $i++) {
            $data = $hoje->copy()->addDays($i);
            $chave = $data->toDateString();
            $itensDia = $itensSemana->get($chave, collect());
            $diaLivre = $cronograma->diaEstaLivre($data, $rotinaSemanal);

            $rotuloDia = match ($i) {
                -2      => 'Anteontem',
                -1      => 'Ontem',
                0       => 'Hoje',
                1       => 'Amanhã',
                default => ucfirst($data->locale('pt_BR')->dayName),
            };

            $pendentesDia = $itensDia->filter(
                fn ($it) => $it->conhecimento?->estado_dominio === EstadoDominio::NAO_INICIADO
            )->count();
            $concluidosDia = $itensDia->count() - $pendentesDia;

            $semanaDias[] = [
                'rotulo'          => $rotuloDia,
                'data_fmt'        => $data->format('d/m'),
                'is_hoje'         => $i === 0,
                'is_passado'      => $i < 0,
                'is_futuro'       => $i > 0,
                'somente_revisao' => ! $diaLivre && ! $cronograma->diaPermiteConteudoNovo($data, $rotinaSemanal),
                'dia_livre'       => $diaLivre,
                'minutos'         => (int) ($minutosPorDia[$chave] ?? 0),
                'pendentes'       => $pendentesDia,
                'concluidos'      => $concluidosDia,
                'total_dia'       => $itensDia->count(),
                'revisoes_dia'    => $diaLivre
                    ? 0
                    : ($i === 0
                        ? (int) $resumo['revisoes_hoje']
                        : (int) ($revisoesPorDia[$chave] ?? 0)),
            ];
        }

        $novosAtrasados = $objetivo
            ? $objetivo->itens()
                ->whereDate('data_planejada', '<', $hoje->toDateString())
                ->whereHas('conhecimento', fn ($q) => $q->folhas()->where('estado_dominio', EstadoDominio::NAO_INICIADO))
                ->count()
            : 0;
        $atrasadosTotal = $novosAtrasados + (int) ($resumo['revisoes_vencidas'] ?? 0);

        // Sequência de dias seguidos estudando (streak)
        $diasComSessao = SessaoPratica::toBase()
            ->select('data_pratica')
            ->distinct()
            ->orderByDesc('data_pratica')
            ->limit(60)
            ->pluck('data_pratica')
            ->map(fn ($dt) => Carbon::parse((string) $dt)->toDateString())
            ->flip();

        $sequenciaDias = 0;
        $cursor = $diasComSessao->has($hoje->toDateString()) ? $hoje->copy() : $hoje->copy()->subDay();
        while ($diasComSessao->has($cursor->toDateString())) {
            $sequenciaDias++;
            $cursor->subDay();
        }

        return view('dashboard', [
            'objetivo'          => $objetivo,
            'resumo'            => $resumo,
            'blocoAtual'        => $blocoAtual,
            'cicloBlocos'       => $objetivo?->cicloBlocos ?? collect(),
            'itensCiclo'        => $itensCiclo,
            'semanaDias'        => $semanaDias,
            'atrasadosTotal'    => $atrasadosTotal,
            'sequenciaDias'     => $sequenciaDias,
            'cobertura'         => $cobertura,
            'totalTopicos'      => $totalTopicos,
            'revisoesPendentes' => $revisoesPendentes,
            'metasHoje'         => $metasHoje,
            'hojeSomenteRevisao' => $hojeSomenteRevisao,
            'hojeDiaLivre'      => $hojeDiaLivre,
            'modoCarga'         => $modoCarga,
            'limiteRevisoes'    => $limiteRevisoes,
            'diasParaZerar'     => $diasParaZerar,
            'errosPendentes'    => RegistroErro::where('superado', false)->count(),
            'topicos'           => Conhecimento::with('pai.pai')->folhas()->orderBy('titulo')->get(),
            'bancas'            => Banca::orderBy('nome')->get(),
            'causasErro'        => CausaErro::cases(),
            'nomeEstudante'     => Configuracao::valor('nome_estudante'),
            'metricas'          => $metricas,
            'filaFlashcards'    => $diagnostico->filaFlashcards($objetivo, $modoCarga),
            'saudeTopicos'      => Conhecimento::folhas()->with('erros')->get()->mapWithKeys(fn (Conhecimento $c) => [$c->id => $diagnostico->scoreSaude($c, $objetivo)]),
        ]);
    }

    public function alterarModoCarga(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'modo_carga' => ['required', 'in:dia_livre,dia_trabalho'],
        ]);

        session(['modo_carga_diaria' => $dados['modo_carga']]);

        return back();
    }

    public function adiar(Request $request): RedirectResponse
    {
        $dados = $request->validate(['conhecimento_id' => ['required', 'exists:conhecimentos,id']]);
        $chave = 'adiados_' . today()->toDateString();
        $adiados = session($chave, []);
        if (! in_array((int) $dados['conhecimento_id'], $adiados, true)) $adiados[] = (int) $dados['conhecimento_id'];
        session([$chave => $adiados]);
        return back()->with('sucesso', 'Assunto movido para o fim da fila de hoje.');
    }

    public function redistribuirRevisoes(MotorRevisaoService $motor): RedirectResponse
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $modoCarga = session('modo_carga_diaria', 'dia_livre');
        $tetoHoje = $motor->limiteRevisoes($modoCarga);
        $resultado = $motor->redistribuirRevisoesAcumuladas($objetivo, $tetoHoje, $modoCarga);

        if ($resultado['redistribuidas'] === 0) {
            return back()->with('sucesso', 'As revisões já estão equilibradas.');
        }

        return back()->with(
            'sucesso',
            "{$resultado['redistribuidas']} revisões redistribuídas em {$resultado['dias']} dias (até {$resultado['ate']}): {$resultado['hoje']} para hoje."
        );
    }
}
