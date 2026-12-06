<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Conhecimento;
use App\Models\Objetivo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConhecimentoController extends Controller
{
    public function index(Request $request): View
    {
        $objetivo = Objetivo::where('ativo', true)->first();
        $filtro = $request->string('filtro')->toString();

        $areas = Conhecimento::with([
            'filhos' => function ($query) use ($filtro) {
                if ($filtro === 'revisar') {
                    $query->revisaoVencida();
                } elseif ($filtro === 'nao_iniciado') {
                    $query->where('estado_dominio', 'NAO_INICIADO');
                }
                $query->withCount([
                    'erros as erros_pendentes_count' => fn ($q) => $q->where('superado', false),
                    'flashcards',
                    'questoes',
                ])->orderBy('id');
            },
        ])->whereNull('parent_id')->orderBy('id')->get();

        return view('conhecimentos.index', compact('objetivo', 'areas', 'filtro'));
    }

    public function show(Conhecimento $conhecimento): View
    {
        $conhecimento->load([
            'pai',
            'flashcards',
            'questoes.banca',
            'sessoes' => fn ($q) => $q->latest('data_pratica')->limit(10),
            'erros' => fn ($q) => $q->latest(),
        ]);

        return view('conhecimentos.show', compact('conhecimento'));
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'parent_id' => ['nullable', 'exists:conhecimentos,id'],
            'titulo'    => ['required', 'string', 'max:180'],
            'resumo'    => ['nullable', 'string'],
        ]);

        Conhecimento::create($dados);

        return back()->with('sucesso', 'Tópico adicionado à árvore de conhecimentos.');
    }
}