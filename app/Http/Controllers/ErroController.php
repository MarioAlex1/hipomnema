<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Conhecimento;
use App\Models\RegistroErro;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErroController extends Controller
{
    public function index(Request $request): View
    {
        $query = RegistroErro::with(['conhecimento.pai', 'banca', 'questao'])->latest();

        if ($request->boolean('apenas_pendentes', true)) {
            $query->where('superado', false);
        }

        if ($request->filled('conhecimento_id')) {
            $query->where('conhecimento_id', $request->integer('conhecimento_id'));
        }

        if ($request->filled('busca')) {
            $termo = '%' . mb_strtolower(trim($request->string('busca')->toString())) . '%';
            $query->where(function ($q) use ($termo): void {
                $q->whereRaw('LOWER(conceito_chave) LIKE ?', [$termo])
                    ->orWhereRaw("LOWER(COALESCE(enunciado_resumido, '')) LIKE ?", [$termo])
                    ->orWhereHas('conhecimento', function ($kq) use ($termo): void {
                        $kq->whereRaw('LOWER(titulo) LIKE ?', [$termo])
                            ->orWhereHas('pai', fn ($pq) => $pq->whereRaw('LOWER(titulo) LIKE ?', [$termo]));
                    });
            });
        }

        $contadoresPendentes = RegistroErro::where('superado', false)
            ->when($request->filled('conhecimento_id'), fn ($q) => $q->where('conhecimento_id', $request->integer('conhecimento_id')))
            ->selectRaw('causa_raiz, COUNT(*) as total')
            ->groupBy('causa_raiz')
            ->pluck('total', 'causa_raiz');

        if ($request->filled('causa')) {
            $query->where('causa_raiz', $request->string('causa')->toString());
        }

        $falhasPorTopico = RegistroErro::where('superado', false)
            ->selectRaw('conhecimento_id, COUNT(*) as total')
            ->groupBy('conhecimento_id')
            ->pluck('total', 'conhecimento_id');

        return view('erros.index', [
            'erros'           => $query->paginate(20),
            'contadores'      => $contadoresPendentes,
            'falhasPorTopico' => $falhasPorTopico,
            'causasErro'      => CausaErro::cases(),
            'topicos'         => Conhecimento::folhas()->with('pai')->orderBy('titulo')->get(),
        ]);
    }

    public function store(Request $request, MotorRevisaoService $motor): RedirectResponse
    {
        $dados = $request->validate([
            'conhecimento_id'     => ['required', 'exists:conhecimentos,id'],
            'banca_id'            => ['nullable', 'exists:bancas,id'],
            'enunciado_resumido'  => ['nullable', 'string'],
            'alternativa_marcada' => ['nullable', 'string', 'max:10'],
            'gabarito'            => ['nullable', 'string', 'max:10'],
            'causa_raiz'          => ['required', Rule::enum(CausaErro::class)],
            'conceito_chave'      => ['required', 'string'],
        ]);

        DB::transaction(function () use ($dados, $motor): void {
            $erro = RegistroErro::create($dados);
            $motor->rebaixarParaD1($erro->conhecimento);
        });

        return back()->with('sucesso', 'Erro registrado e assunto agendado para revisão D1!');
    }

    public function superar(Request $request, RegistroErro $erro): JsonResponse|RedirectResponse
    {
        $erro->update(['superado' => true]);

        if ($request->expectsJson()) {
            return response()->json(['sucesso' => true, 'superado' => true]);
        }

        return back()->with('sucesso', 'Erro marcado como superado!');
    }

    public function update(Request $request, RegistroErro $erro): RedirectResponse
    {
        $dados = $request->validate([
            'causa_raiz'     => ['required', Rule::enum(CausaErro::class)],
            'conceito_chave' => ['required', 'string'],
        ]);

        $erro->update($dados);

        return back()->with('sucesso', 'Nota de erro atualizada!');
    }

    public function atualizarCausa(Request $request, RegistroErro $erro): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $dados = $request->validate([
            'causa_raiz' => ['required', 'in:' . implode(',', array_column(CausaErro::cases(), 'value'))],
        ]);

        $erro->update(['causa_raiz' => $dados['causa_raiz']]);

        if ($request->expectsJson()) {
            return response()->json([
                'sucesso'     => true,
                'causa_raiz'  => $erro->causa_raiz->value,
                'causa_label' => $erro->causa_raiz->label(),
            ]);
        }

        return back()->with('sucesso', 'Causa do erro atualizada.');
    }
}
