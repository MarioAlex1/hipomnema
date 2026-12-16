<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CausaErro;
use App\Models\Conhecimento;
use App\Models\RegistroErro;
use App\Services\MotorRevisaoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ErroController extends Controller
{
    public function index(Request $request): View
    {
        $query = RegistroErro::with(['conhecimento.pai', 'banca'])->latest();

        if ($request->boolean('apenas_pendentes', true)) {
            $query->where('superado', false);
        }

        if ($request->filled('causa')) {
            $query->where('causa_raiz', $request->string('causa')->toString());
        }

        return view('erros.index', [
            'erros'      => $query->paginate(20),
            'contadores' => (clone $query)->reorder()->selectRaw('causa_raiz, COUNT(*) as total')->groupBy('causa_raiz')->pluck('total', 'causa_raiz'),
            'causasErro' => CausaErro::cases(),
            'topicos'    => Conhecimento::whereNotNull('parent_id')->orderBy('titulo')->get(),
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

    public function superar(RegistroErro $erro): RedirectResponse
    {
        $erro->update(['superado' => true]);

        return back()->with('sucesso', 'Erro marcado como superado!');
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
