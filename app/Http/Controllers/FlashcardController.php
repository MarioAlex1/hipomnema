<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Services\MotorRevisaoService;
use App\Services\DiagnosticoService;
use App\Models\Objetivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FlashcardController extends Controller
{
    public function revisar(Request $request, DiagnosticoService $diagnostico): View
    {
        $query = Flashcard::with('conhecimento.pai')
            ->whereDate('proxima_revisao', '<=', today())
            ->orderBy('proxima_revisao');

        if ($request->filled('conhecimento_id')) {
            $query->where('conhecimento_id', $request->integer('conhecimento_id'));
        }

        $objetivo = Objetivo::where('ativo', true)->first();
        $pendentes = $query->get()->sortByDesc(fn (Flashcard $card) => $diagnostico->scoreSaude($card->conhecimento, $objetivo)['score'])->take(session('modo_carga_diaria', 'dia_livre') === 'dia_trabalho' ? 8 : 15)->values();
        $totalCards = Flashcard::count();

        return view('flashcards.revisar', [
            'pendentes'        => $pendentes,
            'cartaAtual'       => $pendentes->first(),
            'totalCards'       => $totalCards,
            'conhecimentoId'   => $request->integer('conhecimento_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'conhecimento_id' => ['required', 'exists:conhecimentos,id'],
            'pergunta'        => ['required', 'string'],
            'resposta'        => ['required', 'string'],
        ]);

        $dados['intervalo_dias'] = 1;
        $dados['proxima_revisao'] = today();

        $card = Flashcard::create($dados);

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'  => true,
                'mensagem' => 'Flashcard criado e já disponível na fila de revisão!',
                'card'     => [
                    'id'              => $card->id,
                    'pergunta'        => $card->pergunta,
                    'resposta'        => $card->resposta,
                    'intervalo_dias'  => $card->intervalo_dias,
                    'proxima_revisao' => $card->proxima_revisao?->format('d/m/Y'),
                    'vencido'         => true,
                ],
            ]);
        }

        return back()->with('sucesso', 'Flashcard criado e já disponível na fila de revisão!');
    }

    public function responder(Request $request, Flashcard $flashcard, MotorRevisaoService $motor): RedirectResponse|JsonResponse
    {
        $dados = $request->validate([
            'acertou' => ['required', 'boolean'],
        ]);

        $acertou = (bool) $dados['acertou'];

        if ($acertou) {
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
            $flashcard->save();
            if ($flashcard->conhecimento) {
                $flashcard->conhecimento->update(['ultima_interacao_real' => now(), 'origem_status' => 'REVISAO']);
            }
        } else {
            $motor->registrarErroFlashcard($flashcard);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'         => true,
                'acertou'         => $acertou,
                'intervalo_dias'  => $flashcard->intervalo_dias,
                'proxima_revisao' => $flashcard->proxima_revisao?->format('d/m/Y'),
            ]);
        }

        return back();
    }
}
