<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Conhecimento;
use App\Models\Flashcard;
use App\Models\RegistroErro;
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
        $escopo = (string) ($request->integer('conhecimento_id') ?: 'todos');
        $pulados = collect(session('flashcards_pulados', [])[$escopo] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->values();

        $query = Flashcard::with('conhecimento.pai')
            ->whereDate('proxima_revisao', '<=', today())
            ->orderBy('proxima_revisao');

        if ($request->filled('conhecimento_id')) {
            $query->where('conhecimento_id', $request->integer('conhecimento_id'));
        }

        $objetivo = Objetivo::where('ativo', true)->first();
        $pendentes = $query->get()->sortByDesc(fn (Flashcard $card) => $diagnostico->scoreSaude($card->conhecimento, $objetivo)['score'])->take(session('modo_carga_diaria', 'dia_livre') === 'dia_trabalho' ? 8 : 15)->values();

        if ($pulados->isNotEmpty()) {
            $disponiveis = $pendentes->reject(fn (Flashcard $card) => $pulados->contains($card->id))->values();

            if ($disponiveis->isNotEmpty()) {
                $pendentes = $disponiveis;
            } else {
                // Quando só restarem cards pulados, inicia a fila novamente para eles não ficarem esquecidos.
                $ultimoPulados = $pulados->last();
                $semCardAtual = $pendentes->reject(fn (Flashcard $card) => $card->id === $ultimoPulados)->values();
                if ($semCardAtual->isNotEmpty()) {
                    $pendentes = $semCardAtual;
                }
                $estadoPulados = session('flashcards_pulados', []);
                unset($estadoPulados[$escopo]);
                session()->put('flashcards_pulados', $estadoPulados);
            }
        }

        $totalCards = Flashcard::count();
        $podeVoltar = ! empty(session('flashcards_pulados', [])[$escopo] ?? []);

        return view('flashcards.revisar', [
            'pendentes'        => $pendentes,
            'cartaAtual'       => $pendentes->first(),
            'totalCards'       => $totalCards,
            'conhecimentoId'   => $request->integer('conhecimento_id') ?: null,
            'podeVoltar'       => $podeVoltar,
        ]);
    }

    public function pular(Request $request, Flashcard $flashcard): RedirectResponse
    {
        $conhecimentoId = $request->integer('conhecimento_id') ?: null;
        $escopo = (string) ($conhecimentoId ?: 'todos');
        $estadoPulados = session('flashcards_pulados', []);
        $estadoPulados[$escopo] = collect($estadoPulados[$escopo] ?? [])
            ->push($flashcard->id)
            ->unique()
            ->values()
            ->all();

        session()->put('flashcards_pulados', $estadoPulados);

        return redirect()->route('flashcards.revisar', $conhecimentoId ? ['conhecimento_id' => $conhecimentoId] : []);
    }

    public function voltar(Request $request, Flashcard $flashcard): RedirectResponse
    {
        $conhecimentoId = $request->integer('conhecimento_id') ?: null;
        $escopo = (string) ($conhecimentoId ?: 'todos');
        $estadoPulados = session('flashcards_pulados', []);
        $pulados = collect($estadoPulados[$escopo] ?? [])->values();

        if ($pulados->isNotEmpty()) {
            $pulados->pop();
            $pulados = $pulados->push($flashcard->id)->unique()->values();
            $estadoPulados[$escopo] = $pulados->all();
            session()->put('flashcards_pulados', $estadoPulados);
        }

        return redirect()->route('flashcards.revisar', $conhecimentoId ? ['conhecimento_id' => $conhecimentoId] : []);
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
            RegistroErro::where('flashcard_id', $flashcard->id)
                ->where('superado', false)
                ->update(['superado' => true]);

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
