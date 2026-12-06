<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CicloBloco;
use App\Services\CicloService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CicloController extends Controller
{
    public function registrar(Request $request, CicloBloco $bloco, CicloService $ciclo): RedirectResponse
    {
        $dados = $request->validate([
            'minutos' => ['required', 'integer', 'min:1', 'max:300'],
        ]);

        $ciclo->registrarMinutos($bloco, (int) $dados['minutos']);

        return back()->with('sucesso', 'Minutos somados ao bloco do ciclo!');
    }
}
