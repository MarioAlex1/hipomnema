<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EstadoDominio;
use App\Models\Banca;
use App\Models\CicloBloco;
use App\Models\Conhecimento;
use App\Models\Configuracao;
use App\Models\Objetivo;
use App\Models\ObjetivoItem;
use App\Models\Flashcard;
use App\Models\Questao;
use App\Models\RegistroErro;
use App\Models\SessaoPratica;
use App\Services\CicloService;
use App\Services\MotorRevisaoService;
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
                    'data_prova' => '2027-01-17',
                    'dias_margem_revisao_final' => 10,
                    'ativo'      => true,
                ]
            );

            // Base previsível para ambientes novos sem sobrescrever a rotina
            // personalizada quando o seeder for executado novamente.
            Configuracao::firstOrCreate(
                ['chave' => 'rotina_semanal'],
                ['valor' => json_encode([
                    'novo_e_revisao',
                    'novo_e_revisao',
                    'novo_e_revisao',
                    'novo_e_revisao',
                    'novo_e_revisao',
                    'novo_e_revisao',
                    'novo_e_revisao',
                ], JSON_THROW_ON_ERROR)],
            );

            // Estrutura atômica fiel ao Edital 001/2026:
            // Conteúdos novos (estudado => false) comprimidos até 2026-12-27,
            // reservando 2026-12-28 a 2027-01-09 exclusivamente para revisões finais, simulados e caderno de erros.
            $edital = [
                'Língua Portuguesa' => [
                    ['titulo' => 'Compreensão, Interpretação, Inferência, Pressupostos e Subentendidos', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-09'],
                    ['titulo' => 'Tipos e Gêneros Textuais, Situação Comunicativa e Funções da Linguagem', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-11'],
                    ['titulo' => 'Coesão, Coerência, Estrutura e Progressão Temática', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-13'],
                    ['titulo' => 'Fonética, Fonologia, Encontros Vocálicos/Consonantais, Dígrafos, Acentuação e Ortografia', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-17'],
                    ['titulo' => 'Morfologia: Classes de Palavras e Processo de Formação', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-23'],
                    ['titulo' => 'Sintaxe do Período Simples e Composto', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-01'],
                    ['titulo' => 'Concordância Verbal e Nominal', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-03'],
                    [
                        'titulo'   => 'Regência Verbal e Nominal e Sintaxe de Colocação (Colocação Pronominal)',
                        'peso'     => 3,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Regência Verbal e Nominal (Crase)', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-08'],
                            ['titulo' => 'Colocação Pronominal (Próclise, Mesóclise e Ênclise)', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-09'],
                        ],
                    ],
                    [
                        'titulo'   => 'Ambiguidade, Polissemia, Intertextualidade, Variações Linguísticas e Pontuação',
                        'peso'     => 2,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Pontuação (Vírgula, Ponto e Vírgula, Dois-Pontos)', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-13'],
                            ['titulo' => 'Semântica, Polissemia, Ambiguidade e Variações Linguísticas', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-14'],
                        ],
                    ],
                ],
                'Matemática' => [
                    ['titulo' => 'Operações com Inteiros, Fracionários, Decimais e Expressões Numéricas', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-10'],
                    ['titulo' => 'Teoria dos Conjuntos, Conjuntos Numéricos, Primos, Fatoração, MDC e MMC', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-20'],
                    ['titulo' => 'Equações do 1º e 2º Graus e Problemas', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-30'],
                    ['titulo' => 'Razões, Proporções, Divisão Proporcional e Regra de Três Simples/Composta', 'peso' => 3, 'estudado' => true,  'data' => '2026-12-04'],
                    [
                        'titulo'   => 'Porcentagem, Juro Simples e Sistemas de Medidas / Monetário',
                        'peso'     => 3,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Porcentagem', 'peso' => 3, 'estudado' => true, 'data' => '2026-12-07'],
                            ['titulo' => 'Juro Simples', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-09'],
                            ['titulo' => 'Sistemas de Medidas e Monetário', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-10'],
                        ],
                    ],
                    ['titulo' => 'Funções: Estudo das Relações, Elementos e Classificação', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-12'],
                    ['titulo' => 'Geometria Plana: Triângulos, Quadriláteros, Polígonos, Relações Métricas e Áreas', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-16'],
                    ['titulo' => 'Geometria Espacial: Retas/Planos, Poliedros, Prismas, Pirâmides, Cilindro, Cone e Esfera', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-20'],
                ],
                'Atualidades e Convivência Societária' => [
                    ['titulo' => 'História, Geografia, Economia, Política e Cultura de Boa Viagem/CE', 'peso' => 3, 'estudado' => true,  'data' => '2026-11-14'],
                    ['titulo' => 'Fatos Atuais (Internacional, Nacional, Estadual e Municipal) e Geopolítica', 'peso' => 2, 'estudado' => true,  'data' => '2026-11-28'],
                    ['titulo' => 'Ciência, Tecnologia, Inovação, TICs e Políticas Públicas', 'peso' => 2, 'estudado' => true,  'data' => '2026-12-05'],
                    ['titulo' => 'Ecologia, Biodiversidade, Desenvolvimento Sustentável e Globalização', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-11'],
                    ['titulo' => 'Democracia, Ética, Cidadania, Sociodiversidade, Direitos Humanos e Relações no Trabalho', 'peso' => 2, 'estudado' => false, 'data' => '2026-12-17'],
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
                    [
                        'titulo'   => 'Administração de SGBDs (PostgreSQL, DB2 e SQL Server), Usuários e Backups',
                        'peso'     => 4,
                        'estudado' => true,
                        'subtemas' => [
                            ['titulo' => 'PostgreSQL (Administração, Roles e Backups)', 'peso' => 4, 'estudado' => true, 'data' => '2026-12-02'],
                            ['titulo' => 'IBM DB2 (Arquitetura e Administração)', 'peso' => 3, 'estudado' => true, 'data' => '2026-12-02'],
                            ['titulo' => 'SQL Server (Administração, Segurança e Backups)', 'peso' => 4, 'estudado' => true, 'data' => '2026-12-02'],
                        ],
                    ],
                    ['titulo' => 'Transações (ACID) e Controle de Concorrência (Bloqueios, Deadlocks, Isolamento)', 'peso' => 5, 'estudado' => true,  'data' => '2026-12-04'],
                    ['titulo' => 'SQL Programável: Triggers, Stored Procedures, Functions, Cursores e Tratamento de Erros', 'peso' => 5, 'estudado' => true,  'data' => '2026-12-05'],
                    ['titulo' => 'Packages, Arrays e Otimização de Consultas / Planos de Execução', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-08'],
                    ['titulo' => 'Bancos de Dados Distribuídos, Big Data e Processamento Distribuído', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-10'],
                    [
                        'titulo'   => 'BI, Data Warehouse, Data Mart, Data Lake, ETL, OLAP, Data Mining e CRISP-DM',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Data Warehouse, Data Mart, Data Lake e ETL', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-11'],
                            ['titulo' => 'OLAP, Data Mining e CRISP-DM', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-12'],
                        ],
                    ],
                    [
                        'titulo'   => 'Bancos NoSQL (Colunas, Grafos, Documentos) e Indexação com Elasticsearch',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'NoSQL (Chave-Valor, Documentos, Colunas e Grafos)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-13'],
                            ['titulo' => 'Indexação e Busca com Elasticsearch', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-14'],
                        ],
                    ],
                ],
                'Específicos — Engenharia de Software' => [
                    ['titulo' => 'Processos Iterativos/Incrementais, Elicitação/Gerenciamento de Requisitos e UX', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-15'],
                    ['titulo' => 'Histórias de Usuário, Critérios de Aceitação, Prototipação, Storytelling e MVP', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-16'],
                    [
                        'titulo'   => 'Práticas Ágeis: Scrum e Kanban',
                        'peso'     => 5,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Scrum (Papéis, Eventos e Artefatos)', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-17'],
                            ['titulo' => 'Kanban (Fluxo, WIP Limit e Métricas)', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-18'],
                            ['titulo' => 'Fundamentos Ágeis, Manifesto e Métricas', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-18'],
                        ],
                    ],
                    ['titulo' => 'Testes de Software (Unitário, Integração, Funcional, Aceitação, Carga, Vulnerabilidade) e Automação', 'peso' => 5, 'estudado' => false, 'data' => '2026-12-19'],
                    [
                        'titulo'   => 'Desenvolvimento Orientado a Testes: TDD, BDD e ATDD',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'TDD (Test-Driven Development)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-20'],
                            ['titulo' => 'BDD (Behavior-Driven Development)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-21'],
                            ['titulo' => 'ATDD (Acceptance Test-Driven Development)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-21'],
                            ['titulo' => 'Integração entre TDD, BDD e ATDD', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-21'],
                        ],
                    ],
                    ['titulo' => 'Análise por Pontos de Função (IFPUG e NESMA)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-22'],
                ],
                'Específicos — Desenvolvimento Web' => [
                    [
                        'titulo'   => 'HTML, Padrões Web W3C e CSS',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'HTML5 e Padrões Web W3C', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-23'],
                            ['titulo' => 'CSS3 (Seletores, Flexbox, Grid e Responsividade)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-23'],
                        ],
                    ],
                    [
                        'titulo'   => 'JavaScript (ECMAScript 6), Bootstrap e jQuery',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'JavaScript (ECMAScript 6+ e DOM)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-24'],
                            ['titulo' => 'Bootstrap e jQuery', 'peso' => 3, 'estudado' => false, 'data' => '2026-12-25'],
                        ],
                    ],
                    [
                        'titulo'   => 'PHP, Java EE e Servidores de Aplicação (Noções de Tomcat e JBoss)',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'PHP (Fundamentos, POO e Web)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-25'],
                            ['titulo' => 'Java EE e Servidores de Aplicação (Tomcat e JBoss)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-26'],
                        ],
                    ],
                    [
                        'titulo'   => 'Acessibilidade Web: Diretrizes WCAG e Modelo eMAG',
                        'peso'     => 4,
                        'estudado' => false,
                        'subtemas' => [
                            ['titulo' => 'Acessibilidade Web: Diretrizes WCAG', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-27'],
                            ['titulo' => 'Modelo de Acessibilidade em Governo Eletrônico (eMAG)', 'peso' => 4, 'estudado' => false, 'data' => '2026-12-27'],
                        ],
                    ],
                ],
            ];

            $ordem = 1;

            foreach ($edital as $area => $topicos) {
                $parentRaizId = null;
                if (str_starts_with($area, 'Específicos — ')) {
                    $pastaEspecifica = Conhecimento::firstOrCreate(
                        ['titulo' => 'Específica de TI', 'parent_id' => null],
                        ['estado_dominio' => EstadoDominio::NAO_INICIADO]
                    );
                    $parentRaizId = $pastaEspecifica->id;
                }

                $raiz = Conhecimento::firstOrCreate(
                    ['titulo' => $area, 'parent_id' => $parentRaizId],
                    ['estado_dominio' => EstadoDominio::NAO_INICIADO]
                );

                foreach ($topicos as $item) {
                    $subtemas = $item['subtemas'] ?? null;

                    if (is_array($subtemas) && $subtemas !== []) {
                        $topicoPai = Conhecimento::firstOrCreate(
                            ['titulo' => $item['titulo'], 'parent_id' => $raiz->id],
                            ['estado_dominio' => EstadoDominio::NAO_INICIADO]
                        );

                        // Remove apenas o vínculo antigo de ObjetivoItem do nó composto (sem apagar sessões/erros)
                        ObjetivoItem::where('objetivo_id', $objetivo->id)
                            ->where('conhecimento_id', $topicoPai->id)
                            ->delete();

                        foreach ($subtemas as $sub) {
                            $this->garantirFolhaEItemEdital($objetivo, $topicoPai, $sub, $ordem++);
                        }

                        // A atomização não pode deixar histórico no nó agrupador: RN07 só
                        // considera folhas e, portanto, esses registros seriam invisíveis.
                        $this->migrarHistoricoDoAgrupador($topicoPai);
                    } else {
                        $this->garantirFolhaEItemEdital($objetivo, $raiz, $item, $ordem++);
                    }
                }
            }

            // Remove vínculos legados de edital em qualquer nó que passou a ser agrupador.
            ObjetivoItem::whereHas('conhecimento', fn ($q) => $q->whereHas('children'))->delete();

            // Monta os 4 blocos iniciais em ordem cronológica e intercalando disciplinas
            if (CicloBloco::where('objetivo_id', $objetivo->id)->doesntExist()) {
                app(CicloService::class)->sincronizarComCronograma($objetivo, 4);
            }

            // Distribui as revisões pendentes de forma equilibrada sem acumular tudo em 1 único dia
            app(MotorRevisaoService::class)->redistribuirRevisoesAcumuladas($objetivo);
        });
    }

    private function migrarHistoricoDoAgrupador(Conhecimento $topicoPai): void
    {
        $destino = $topicoPai->nosFolhaDescendentes()->sortBy('id')->first();
        if (! $destino || $destino->id === $topicoPai->id) {
            return;
        }

        foreach ([SessaoPratica::class, Questao::class, Flashcard::class, RegistroErro::class] as $model) {
            $model::where('conhecimento_id', $topicoPai->id)
                ->update(['conhecimento_id' => $destino->id]);
        }

        // Blocos criados antes da atomização também precisam apontar para uma folha;
        // caso contrário a sala receberia um bloco que RN07 não pode executar.
        CicloBloco::where('conhecimento_id', $topicoPai->id)
            ->update(['conhecimento_id' => $destino->id]);

        // Os contadores pertencem ao nó-folha depois da migração. Zerar a origem torna a
        // rotina idempotente em execuções subsequentes do seeder.
        if ((int) $topicoPai->total_questoes > 0 || (int) $topicoPai->total_acertos > 0) {
            $destino->total_questoes += (int) $topicoPai->total_questoes;
            $destino->total_acertos += (int) $topicoPai->total_acertos;
        }

        if ($topicoPai->estado_dominio !== EstadoDominio::NAO_INICIADO) {
            $destino->estado_dominio = $topicoPai->estado_dominio;
            $destino->intervalo_dias = max((int) $destino->intervalo_dias, (int) $topicoPai->intervalo_dias);
            $destino->ultimo_estudo = $topicoPai->ultimo_estudo ?? $destino->ultimo_estudo;
            $destino->proxima_revisao = $topicoPai->proxima_revisao ?? $destino->proxima_revisao;
        }

        $destino->save();
        $topicoPai->update([
            'total_questoes' => 0,
            'total_acertos' => 0,
            'estado_dominio' => EstadoDominio::NAO_INICIADO,
            'intervalo_dias' => 0,
            'ultimo_estudo' => null,
            'proxima_revisao' => null,
        ]);
    }

    /**
     * @param array{titulo: string, peso: int, estudado: bool, data: string} $item
     */
    private function garantirFolhaEItemEdital(Objetivo $objetivo, Conhecimento $pai, array $item, int $ordem): void
    {
        $estudado = $item['estudado'];

        $conhecimento = Conhecimento::firstOrCreate(
            ['titulo' => $item['titulo'], 'parent_id' => $pai->id],
            [
                'estado_dominio'  => $estudado ? EstadoDominio::ESTUDADO : EstadoDominio::NAO_INICIADO,
                'intervalo_dias'  => $estudado ? 1 : 0,
                'ultimo_estudo'   => $estudado ? $item['data'] : null,
                'proxima_revisao' => $estudado ? today() : null,
            ]
        );

        // firstOrCreate não altera linhas de um banco já populado. Quando o edital
        // passa a marcar uma folha como estudada, sincronizamos também essa linha
        // legada sem rebaixar estados mais avançados.
        if ($estudado && $conhecimento->estado_dominio === EstadoDominio::NAO_INICIADO) {
            $conhecimento->update([
                'estado_dominio' => EstadoDominio::ESTUDADO,
                'intervalo_dias' => 1,
                'ultimo_estudo' => $item['data'],
                'proxima_revisao' => today(),
            ]);
        }

        ObjetivoItem::updateOrCreate(
            [
                'objetivo_id'     => $objetivo->id,
                'conhecimento_id' => $conhecimento->id,
            ],
            [
                'texto_edital'   => $item['titulo'],
                'peso'           => $item['peso'],
                'ordem'          => $ordem,
                'data_planejada' => $item['data'],
            ]
        );
    }
}
