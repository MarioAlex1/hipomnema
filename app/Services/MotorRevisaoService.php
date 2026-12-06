<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EstadoDominio;
use App\Models\Conhecimento;
use App\Models\SessaoPratica;

class MotorRevisaoService
{
    private const ESCADA = [0, 1, 3, 7, 15, 30, 60];

    public function processarSessao(SessaoPratica $sessao): void
    {
        $conhecimento = $sessao->conhecimento;
        $conhecimento->ultimo_estudo = $sessao->data_pratica ?? today();

        // Caso 1: Estudo teórico inicial (sem bateria de questões)
        if ($sessao->tipo === 'TEORIA' && $sessao->total_questoes === 0) {
            if ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
                $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
                $conhecimento->intervalo_dias = 1;
                $conhecimento->proxima_revisao = today()->addDay();
            }

            $conhecimento->save();
            return;
        }

        // Caso 2: Prática com questões ou Revisão Ativa
        if ($sessao->total_questoes > 0) {
            $conhecimento->total_questoes += $sessao->total_questoes;
            $conhecimento->total_acertos += $sessao->acertos;

            $taxaSessao = ($sessao->acertos / $sessao->total_questoes) * 100;

            // RN03: Acertou menos de 70% na sessão -> volta para D1
            if ($taxaSessao < 70.0) {
                $this->rebaixarParaD1($conhecimento);
                return;
            }

            // RN01: Acertou >= 70% -> sobe 1 degrau na escada D1 -> D60
            $novoIntervalo = $this->avancarIntervalo($conhecimento->intervalo_dias);
            $conhecimento->intervalo_dias = $novoIntervalo;
            $conhecimento->proxima_revisao = today()->addDays($novoIntervalo);

            // RN02: Promove o estado de domínio conforme o degrau e taxa acumulada
            $conhecimento->estado_dominio = $this->calcularEstadoDominio($conhecimento);
        }

        $conhecimento->save();
    }

    public function rebaixarParaD1(Conhecimento $conhecimento): void
    {
        $conhecimento->intervalo_dias = 1;
        $conhecimento->proxima_revisao = today()->addDay();

        // Se já estava consolidado ou dominado, regride para REVISADO
        if (in_array($conhecimento->estado_dominio, [EstadoDominio::CONSOLIDADO, EstadoDominio::DOMINADO], true)) {
            $conhecimento->estado_dominio = EstadoDominio::REVISADO;
        } elseif ($conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
            $conhecimento->estado_dominio = EstadoDominio::ESTUDADO;
        }

        $conhecimento->save();
    }

    private function avancarIntervalo(int $intervaloAtual): int
    {
        $indiceAtual = array_search($intervaloAtual, self::ESCADA, true);

        // Se por algum motivo o intervalo não estiver na escada, começa em 1 dia
        if ($indiceAtual === false) {
            return 1;
        }

        $proximoIndice = min($indiceAtual + 1, count(self::ESCADA) - 1);

        return self::ESCADA[$proximoIndice];
    }

    private function calcularEstadoDominio(Conhecimento $conhecimento): EstadoDominio
    {
        $semErrosPendentes = $conhecimento->erros()->where('superado', false)->doesntExist();

        if (
            $conhecimento->intervalo_dias >= 30
            && $conhecimento->taxaAcerto() >= 85.0
            && $semErrosPendentes
        ) {
            return EstadoDominio::DOMINADO;
        }

        if ($conhecimento->intervalo_dias >= 7) {
            return EstadoDominio::CONSOLIDADO;
        }

        return EstadoDominio::REVISADO;
    }
}