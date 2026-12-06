<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EstadoDominio;
use App\Models\Banca;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BoaViagemCetredeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $banca = Banca::firstOrCreate(
                ['nome' => 'Fundação CETREDE'],
                [
                    'estilo'      => 'Múltipla escolha (A a E)',
                    'observacoes' => 'Cobra definições exatas de engenharia de software, SQL padrão/SGBDs e interpretação gramatical.',
                ]
            );

            $objetivo = Objetivo::firstOrCreate(
                ['titulo' => 'Programador - T.I. | Prefeitura de Boa Viagem/CE'],
                [
                    'banca_id'   => $banca->id,
                    'data_prova' => '2027-01-10',
                    'ativo'      => true,
                ]
            );

            // Estrutura completa fiel ao Edital 001/2026 + seu status real em 06/12/2026
            $edital = [
                'Língua Portuguesa' => [
                    ['titulo' => 'Compreensão, Interpretação, Inferência, Pressupostos e Subentendidos', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-09'],
                    ['titulo' => 'Tipos e Gêneros Textuais, Situação Comunicativa e Funções da Linguagem', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-11'],
                    ['titulo' => 'Coesão, Coerência, Estrutura e Progressão Temática', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-13'],
                    ['titulo' => 'Fonética, Fonologia, Encontros Vocálicos/Consonantais, Dígrafos, Acentuação e Ortografia', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-17'],
                    ['titulo' => 'Morfologia: Classes de Palavras e Processo de Formação', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-23'],
                    ['titulo' => 'Sintaxe do Período Simples e Composto', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-01'],
                    ['titulo' => 'Concordância Verbal e Nominal', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-03'],
                    ['titulo' => 'Regência Verbal e Nominal e Sintaxe de Colocação (Colocação Pronominal)', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-08'],
                    ['titulo' => 'Ambiguidade, Polissemia, Intertextualidade, Variações Linguísticas e Pontuação', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-15'],
                ],
                'Matemática' => [
                    ['titulo' => 'Operações com Inteiros, Fracionários, Decimais e Expressões Numéricas', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-10'],
                    ['titulo' => 'Teoria dos Conjuntos, Conjuntos Numéricos, Primos, Fatoração, MDC e MMC', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-20'],
                    ['titulo' => 'Equações do 1º e 2º Graus e Problemas', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-30'],
                    ['titulo' => 'Razões, Proporções, Divisão Proporcional e Regra de Três Simples/Composta', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-04'],
                    ['titulo' => 'Porcentagem, Juro Simples e Sistemas de Medidas / Monetário', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-07'],
                    ['titulo' => 'Funções: Estudo das Relações, Elementos e Classificação', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-11'],
                    ['titulo' => 'Geometria Plana: Triângulos, Quadriláteros, Polígonos, Relações Métricas e Áreas', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-18'],
                    ['titulo' => 'Geometria Espacial: Retas/Planos, Poliedros, Prismas, Pirâmides, Cilindro, Cone e Esfera', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-30'],
                ],
                'Atualidades e Convivência Societária' => [
                    ['titulo' => 'História, Geografia, Economia, Política e Cultura de Boa Viagem/CE', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-14'],
                    ['titulo' => 'Fatos Atuais (Internacional, Nacional, Estadual e Municipal) e Geopolítica', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-28'],
                    ['titulo' => 'Ciência, Tecnologia, Inovação, TICs e Políticas Públicas', 'peso' => 2, 'estudado' => true,  'data' => '2026-12-05'],
                    ['titulo' => 'Ecologia, Biodiversidade, Desenvolvimento Sustentável e Globalização', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-12'],
                    ['titulo' => 'Democracia, Ética, Cidadania, Sociodiversidade, Direitos Humanos e Relações no Trabalho', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-19'],
                ],
                'Específicos — Lógica de Programação e Estruturas' => [
                    ['titulo' => 'Algoritmos, Tipos de Dados, Variáveis, Expressões, Controle, Funções e Recursividade', 'peso' => 4, 'estudado' => true, 'data' => '2026-11-12'],
                    ['titulo' => 'Programação Estruturada e Programação Orientada a Objetos (POO)', 'peso' => 5, 'estudado' => true, 'data' => '2026-11-13'],
                    ['titulo' => 'Estruturas de Dados (Listas, Pilhas, Filas, Árvores), Ordenação, Pesquisa, Hashing e Big O', 'peso' => 5, 'estudado' => true, 'data' => '2026-11-14'],
                ],
                'Específicos — Banco de Dados' => [
                    ['titulo' => 'Fundamentos de SGBD, Esquema, Campos, Registros, Índices e Relacionamentos', 'peso' => 4, 'estudado' => true,  'data' => '2026-11-17'],
                    ['titulo' => 'Modelagem MER, Notação IDEF1X, Projeto Lógico e Modelo Relacional', 'peso' => 5, 'estudado' => true,  'data' => '2026-11-20'],
                    ['titulo' => 'Normalização de Dados (1FN, 2FN, 3FN) e Álgebra Relacional', 'peso' => 5, 'estudado' => true,  'data' => '2026-11-23'],
                    ['titulo' => 'Linguagem SQL: DDL, DML, DCL, TCL, JOINs, Agregações, Subconsultas e Views', 'peso' => 5, 'estudado' => true,  'data' => '2026-11-28'],
                    ['titulo' => 'Administração de SGBDs (PostgreSQL, DB2 e SQL Server), Usuários e Backups', 'peso' => 4, 'estudado' => true,  'data' => '2026-12-02'],
                    ['titulo' => 'Transações (ACID) e Controle de Concorrência (Bloqueios, Deadlocks, Isolamento)', 'peso' => 5, 'estudado' => true,  'data' => '2026-12-04'],
                    ['titulo' => 'SQL Programável: Triggers, Stored Procedures, Functions, Cursores e Tratamento de Erros', 'peso' => 5, 'estudado' => true,  'data' => '2026-12-05'],
                    ['titulo' => 'Packages, Arrays e Otimização de Consultas / Planos de Execução', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-08'],
                    ['titulo' => 'Bancos de Dados Distribuídos, Big Data e Processamento Distribuído', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-09'],
                    ['titulo' => 'BI, Data Warehouse, Data Mart, Data Lake, ETL, OLAP, Data Mining e CRISP-DM', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-11'],
                    ['titulo' => 'Bancos NoSQL (Colunas, Grafos, Documentos) e Indexação com Elasticsearch', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-12'],
                ],
                'Específicos — Engenharia de Software' => [
                    ['titulo' => 'Processos Iterativos/Incrementais, Elicitação/Gerenciamento de Requisitos e UX', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-16'],
                    ['titulo' => 'Histórias de Usuário, Critérios de Aceitação, Prototipação, Storytelling e MVP', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-18'],
                    ['titulo' => 'Práticas Ágeis: Scrum e Kanban', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-19'],
                    ['titulo' => 'Testes de Software (Unitário, Integração, Funcional, Aceitação, Carga, Vulnerabilidade) e Automação', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-24'],
                    ['titulo' => 'Desenvolvimento Orientado a Testes: TDD, BDD e ATDD', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-23'],
                    ['titulo' => 'Análise por Pontos de Função (IFPUG e NESMA)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-26'],
                ],
                'Específicos — Desenvolvimento Web' => [
                    ['titulo' => 'HTML, Padrões Web W3C e CSS', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-29'],
                    ['titulo' => 'JavaScript (ECMAScript 6), Bootstrap e jQuery', 'peso' => 4, 'estudado' => false, 'data' => '2027-01-01'],
                    ['titulo' => 'PHP, Java EE e Servidores de Aplicação (Noções de Tomcat e JBoss)', 'peso' => 4, 'estudado' => false, 'data' => '2027-01-02'],
                    ['titulo' => 'Acessibilidade Web: Diretrizes WCAG e Modelo eMAG', 'peso' => 4, 'estudado' => false, 'data' => '2027-01-03'],
                ],
            ];

            $ordem = 1;
            $blocosCiclo = [];

            foreach ($edital as $area => $topicos) {
                $raiz = Conhecimento::firstOrCreate(
                    ['titulo' => $area, 'parent_id' => null],
                    ['estado_dominio' => EstadoDominio::NAO_INICIADO]
                );

                foreach ($topicos as $item) {
                    $estudado = $item['estudado'];

                    $conhecimento = Conhecimento::firstOrCreate(
                        ['titulo' => $item['titulo'], 'parent_id' => $raiz->id],
                        [
                            'estado_dominio'  => $estudado ? EstadoDominio::ESTUDADO : EstadoDominio::NAO_INICIADO,
                            'intervalo_dias'  => $estudado ? 1 : 0,
                            'ultimo_estudo'   => $estudado ? $item['data'] : null,
                            'proxima_revisao' => $estudado ? today() : null, // Pendentes de revisão aparecem hoje
                        ]
                    );

                    ObjetivoItem::firstOrCreate(
                        [
                            'objetivo_id'     => $objetivo->id,
                            'conhecimento_id' => $conhecimento->id,
                        ],
                        [
                            'texto_edital'   => $item['titulo'],
                            'peso'           => $item['peso'],
                            'ordem'          => $ordem++,
                            'data_planejada' => $item['data'],
                        ]
                    );

                    // Separa os assuntos da Semana 5 (07/12) e revisões para o ciclo inicial
                    if (count($blocosCiclo) < 6 && in_array($item['data'], ['2026-12-05', '2026-12-07', '2026-12-08', '2026-12-09'], true)) {
                        $blocosCiclo[] = $conhecimento;
                    }
                }
            }

            // Monta a primeira volta do ciclo diário (75m Específicos / 60m Gerais)
            if (CicloBloco::where('objetivo_id', $objetivo->id)->doesntExist()) {
                foreach ($blocosCiclo as $idx => $conhecimento) {
                    $isEspecifico = str_starts_with($conhecimento->pai?->titulo ?? '', 'Específicos');

                    CicloBloco::create([
                        'objetivo_id'     => $objetivo->id,
                        'conhecimento_id' => $conhecimento->id,
                        'ordem'           => $idx + 1,
                        'minutos_meta'    => $isEspecifico ? 75 : 60,
                    ]);
                }
            }
        });
    }
}