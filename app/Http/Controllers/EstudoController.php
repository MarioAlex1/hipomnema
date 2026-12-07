<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Banca;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EstudoController extends Controller
{
    public function show(Conhecimento $conhecimento): View
    {
        $conhecimento->load([
            'pai',
            'flashcards' => fn ($q) => $q->orderBy('proxima_revisao'),
            'questoes.banca',
            'erros' => fn ($q) => $q->where('superado', false)->latest(),
            'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(5),
        ]);

        // Sobe na hierarquia (subassunto -> assunto -> disciplina) para achar o bloco no ciclo ativo
        $objetivo = Objetivo::where('ativo', true)->first();
        $blocoCiclo = null;

        if ($objetivo) {
            $idsHierarquia = [];
            $atual = $conhecimento;
            while ($atual) {
                $idsHierarquia[] = $atual->id;
                $atual = $atual->pai;
            }

            $blocoCiclo = CicloBloco::where('objetivo_id', $objetivo->id)
                ->whereIn('conhecimento_id', $idsHierarquia)
                ->first();
        }

        return view('estudar.show', [
            'conhecimento' => $conhecimento,
            'blocoCiclo'   => $blocoCiclo,
            'bancas'       => Banca::orderBy('nome')->get(),
            'causasErro'   => CausaErro::cases(),
        ]);
    }

    public function salvarResumo(Request $request, Conhecimento $conhecimento): RedirectResponse
    {
        $dados = $request->validate([
            'resumo' => ['nullable', 'string'],
        ]);

        $conhecimento->update(['resumo' => $dados['resumo']]);

        return back()->with('sucesso', 'Material e anotações do tópico salvos!');
    }
}