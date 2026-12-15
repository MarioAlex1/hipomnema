<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $duplicadoConhecimento = DB::table('objetivo_itens')
                ->select('objetivo_id', 'conhecimento_id')
                ->groupBy('objetivo_id', 'conhecimento_id')
                ->havingRaw('COUNT(*) > 1')
                ->first();

            if ($duplicadoConhecimento) {
                throw new RuntimeException(sprintf(
                    'Não foi possível blindar objetivo_itens: duplicidade objetivo_id=%d, conhecimento_id=%d.',
                    $duplicadoConhecimento->objetivo_id,
                    $duplicadoConhecimento->conhecimento_id,
                ));
            }

            $duplicadoOrdem = DB::table('objetivo_itens')
                ->select('objetivo_id', 'ordem')
                ->groupBy('objetivo_id', 'ordem')
                ->havingRaw('COUNT(*) > 1')
                ->first();

            if ($duplicadoOrdem) {
                throw new RuntimeException(sprintf(
                    'Não foi possível blindar objetivo_itens: ordem %d duplicada no objetivo %d.',
                    $duplicadoOrdem->ordem,
                    $duplicadoOrdem->objetivo_id,
                ));
            }

            $ordemInvalida = DB::table('objetivo_itens')
                ->where('ordem', '<', 1)
                ->value('id');

            if ($ordemInvalida !== null) {
                throw new RuntimeException(sprintf(
                    'Não foi possível blindar objetivo_itens: ordem inválida no registro %d.',
                    $ordemInvalida,
                ));
            }

            $this->adicionarConstraintSeAusente(
                'uq_objetivo_conhecimento',
                'UNIQUE (objetivo_id, conhecimento_id)',
            );

            $this->adicionarConstraintSeAusente(
                'uq_objetivo_itens_objetivo_ordem',
                'UNIQUE (objetivo_id, ordem) DEFERRABLE INITIALLY DEFERRED',
            );

            $this->adicionarConstraintSeAusente(
                'chk_objetivo_itens_peso_positivo',
                'CHECK (peso >= 1)',
            );

            $this->adicionarConstraintSeAusente(
                'chk_objetivo_itens_ordem_positiva',
                'CHECK (ordem >= 1)',
            );

            DB::statement('ALTER TABLE objetivo_itens ALTER COLUMN ordem SET DEFAULT 1');

            $indice = DB::selectOne(
                "SELECT 1 FROM pg_indexes WHERE schemaname = current_schema() AND indexname = 'idx_objetivo_itens_agenda_ordem'"
            );

            if (! $indice) {
                DB::statement(
                    'CREATE INDEX idx_objetivo_itens_agenda_ordem ON objetivo_itens (objetivo_id, data_planejada, ordem)'
                );
            }
        });
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_objetivo_itens_agenda_ordem');
        DB::statement('ALTER TABLE objetivo_itens ALTER COLUMN ordem SET DEFAULT 0');
        DB::statement('ALTER TABLE objetivo_itens DROP CONSTRAINT IF EXISTS chk_objetivo_itens_ordem_positiva');
        DB::statement('ALTER TABLE objetivo_itens DROP CONSTRAINT IF EXISTS chk_objetivo_itens_peso_positivo');
        DB::statement('ALTER TABLE objetivo_itens DROP CONSTRAINT IF EXISTS uq_objetivo_itens_objetivo_ordem');
    }

    private function adicionarConstraintSeAusente(string $nome, string $definicao): void
    {
        $existe = DB::selectOne(
            'SELECT 1 FROM pg_constraint WHERE conrelid = ?::regclass AND conname = ?',
            ['objetivo_itens', $nome],
        );

        if (! $existe) {
            DB::statement("ALTER TABLE objetivo_itens ADD CONSTRAINT {$nome} {$definicao}");
        }
    }
};
