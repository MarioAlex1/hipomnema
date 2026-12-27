<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

class RecriarBancoTestes extends Command
{
    protected $signature = 'testes:recriar-banco
        {--force : Executa sem pedir confirmação}';

    protected $description = 'Recria somente o banco PostgreSQL de testes, aplica migrations e semeia o edital CETREDE';

    public function handle(): int
    {
        $config = config('database.connections.pgsql');
        $database = (string) ($config['database'] ?? '');

        if (! preg_match('/^[a-zA-Z0-9_]+_testing$/', $database)) {
            $this->error('Operação bloqueada: o banco precisa terminar com _testing.');
            $this->line("Banco configurado: {$database}");
            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Recriar e apagar todo o banco '{$database}'?")) {
            $this->warn('Operação cancelada.');
            return self::SUCCESS;
        }

        $this->warn("Recriando apenas o banco de testes '{$database}'...");

        try {
            $pdo = new PDO(
                sprintf(
                    'pgsql:host=%s;port=%s;dbname=postgres',
                    $config['host'] ?? '127.0.0.1',
                    $config['port'] ?? '5432',
                ),
                $config['username'] ?? null,
                $config['password'] ?? null,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
            );
            $identificador = '"' . str_replace('"', '""', $database) . '"';
            $pdo->exec("DROP DATABASE IF EXISTS {$identificador} WITH (FORCE)");
            $pdo->exec("CREATE DATABASE {$identificador}");
            unset($pdo);

            DB::purge('pgsql');
            $migrations = collect(glob(database_path('migrations/*.php')) ?: [])->sort()->values();
            $normalizacoes = [
                '2026_12_27_000003_normalize_cetrede_knowledge_history.php',
                '2026_12_27_000004_refine_integrated_testing_history.php',
                '2026_12_27_000005_normalize_web_parent_history.php',
            ];
            $migrationsEstruturais = $migrations
                ->reject(fn (string $path) => in_array(basename($path), $normalizacoes, true))
                ->all();

            $migrate = $this->call('migrate:fresh', [
                '--database' => 'pgsql',
                '--force' => true,
                '--path' => $migrationsEstruturais,
                '--realpath' => true,
            ]);
            if ($migrate !== self::SUCCESS) {
                $this->error('Falha ao executar as migrations.');
                return self::FAILURE;
            }

            $seed = $this->call('db:seed', [
                '--database' => 'pgsql',
                '--class' => 'Database\\Seeders\\BoaViagemCetredeSeeder',
                '--force' => true,
            ]);
            if ($seed !== self::SUCCESS) {
                $this->error('Falha ao executar o seeder CETREDE.');
                return self::FAILURE;
            }

            $normalizacoesPaths = $migrations
                ->filter(fn (string $path) => in_array(basename($path), $normalizacoes, true))
                ->all();
            $normalizar = $this->call('migrate', [
                '--database' => 'pgsql',
                '--force' => true,
                '--path' => $normalizacoesPaths,
                '--realpath' => true,
            ]);
            if ($normalizar !== self::SUCCESS) {
                $this->error('Falha ao executar as normalizações históricas CETREDE.');
                return self::FAILURE;
            }

            $this->info("Banco '{$database}' recriado com migrations e seeder CETREDE.");
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Não foi possível recriar o banco de testes: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
