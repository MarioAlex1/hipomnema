<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Configuracao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConfiguracaoController extends Controller
{
    public function salvarNome(Request $request): RedirectResponse
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'min:2', 'max:80'],
        ], [
            'nome.required' => 'Informe seu nome.',
            'nome.min' => 'Informe pelo menos 2 caracteres.',
            'nome.max' => 'O nome pode ter no máximo 80 caracteres.',
        ]);

        Configuracao::definir('nome_estudante', trim($dados['nome']));

        return back()->with('sucesso', 'Nome salvo com sucesso.');
    }
}
