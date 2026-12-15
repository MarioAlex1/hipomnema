<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Objetivo;
use App\Services\CronogramaService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class RebalancearAgendaObjetivo extends Command
{
    protected $signature = 'objetivo:rebalancear-agenda
        {objetivo_id : ID do objetivo}
        {--ate= : Data limite no formato YYYY-MM-DD}
        {--por-dia=4 : Limite desejado de itens por dia}';

    protected $description = 'Redistribui conteúdo novo pendente sem alterar histórico ou relacionamentos';

    public function handle(CronogramaService $cronograma): int
    {
        $objetivo = Objetivo::find($this->argument('objetivo_id'));
        if (! $objetivo) {
            $this->error('Objetivo não encontrado.');
            return self::FAILURE;
        }

        try {
            $ate = $this->option('ate') ? Carbon::createFromFormat('Y-m-d', (string) $this->option('ate'))->startOfDay() : null;
        } catch (Throwable) {
            $this->error('A opção --ate deve usar o formato YYYY-MM-DD.');
            return self::FAILURE;
        }

        $limite = max(1, min(20, (int) $this->option('por-dia')));
        $resultado = $cronograma->rebalancearAgenda($objetivo, $ate, $limite);

        $this->info(sprintf(
            '%d itens pendentes redistribuídos de %s até %s.',
            $resultado['atualizados'],
            $resultado['inicio'],
            $resultado['fim'],
        ));

        return self::SUCCESS;
    }
}
