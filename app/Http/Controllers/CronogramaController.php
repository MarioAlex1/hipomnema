<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Services\DiagnosticoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CronogramaController extends Controller
{
    public function index(Request $request, DiagnosticoService $diagnostico): View
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $disciplinaId = $request->integer('disciplina_id') ?: null;
        $nos = Conhecimento::folhas()->with('pai.pai.pai')->get();
        if ($disciplinaId) {
            $disciplina = Conhecimento::with('filhos.filhos.filhos')->find($disciplinaId);
            if ($disciplina) {
                $ids = $disciplina->nosFolhaDescendentes()->pluck('id');
                $nos = $nos->whereIn('id', $ids)->values();
            }
        }

        $itens = $objetivo?->itens()->whereIn('conhecimento_id', $nos->pluck('id'))->get()->keyBy('conhecimento_id') ?? collect();
        $periodos = ['Hoje' => [], 'Amanhã' => [], 'Próximos 7 dias' => [], 'Futuro' => []];
        foreach ($nos as $no) {
            $datas = collect();
            $item = $itens->get($no->id);
            if ($item?->data_planejada) $datas->push(['tipo' => 'Novo tópico', 'data' => $item->data_planejada, 'obj' => $no]);
            if ($no->proxima_revisao && $no->estado_dominio?->value !== 'NAO_INICIADO') $datas->push(['tipo' => 'Revisão', 'data' => $no->proxima_revisao, 'obj' => $no]);
            foreach ($datas as $entrada) {
                $dias = today()->diffInDays($entrada['data']->copy()->startOfDay(), false);
                $grupo = $dias === 0 ? 'Hoje' : ($dias === 1 ? 'Amanhã' : ($dias >= 2 && $dias <= 7 ? 'Próximos 7 dias' : 'Futuro'));
                $periodos[$grupo][] = $entrada;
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
        ]);
    }
}
