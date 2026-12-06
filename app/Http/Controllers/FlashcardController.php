<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Conhecimento;
use App\Models\Flashcard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function revisar(Request $request): View
    {
        $query = Flashcard::with('conhecimento.pai')
            ->whereDate('proxima_revisao', '<=', today())
            ->orderBy('proxima_revisao');

        if ($request->filled('conhecimento_id')) {
            $query->where('conhecimento_id', $request->integer('conhecimento_id'));
        }

        $pendentes = $query->get();
        $totalCards = Flashcard::count();

        return view('flashcards.revisar', [
            'pendentes'        => $pendentes,
            'cartaAtual'       => $pendentes->first(),
            'totalCards'       => $totalCards,
            'conhecimentoId'   => $request->integer('conhecimento_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'pergunta'        => ['required', 'string'],
            'resposta'        => ['required', 'string'],
        ]);

        $dados['intervalo_dias'] = 1;
        $dados['proxima_revisao'] = today();

        Flashcard::create($dados);

        return back()->with('sucesso', 'Flashcard criado e já disponível na fila de revisão!');
    }

    public function responder(Request $request, Flashcard $flashcard): RedirectResponse
    {
        $dados = $request->validate([
            'acertou' => ['required', 'boolean'],
        ]);

        if ((bool) $dados['acertou']) {
            $novoIntervalo = match (true) {
                $flashcard->intervalo_dias <= 1 => 3,
                $flashcard->intervalo_dias <= 3 => 7,
                $flashcard->intervalo_dias <= 7 => 15,
                $flashcard->intervalo_dias <= 15 => 30,
                default => 60,
            };

            $flashcard->intervalo_dias = $novoIntervalo;
            $flashcard->revisoes_certas++;
            $flashcard->proxima_revisao = today()->addDays($novoIntervalo);
        } else {
            $flashcard->intervalo_dias = 1;
            $flashcard->revisoes_erradas++;
            $flashcard->proxima_revisao = today()->addDay();
        }

        $flashcard->save();

        return back();
    }
}