# Hipomnema

Hipomnema (do grego hypomnēma) — Eram os cadernos pessoais usados na Antiguidade para registrar conceitos-chave, revisar falhas do dia e transformar teoria em hábito mental.

Sistema local de estudos para organizar edital, ciclo, revisões, flashcards, questões e caderno de erros.

## Rodar com Docker

Pré-requisito: Docker com Docker Compose.

```bash
docker compose up --build -d
```

Abra <http://localhost:8000>. O container instala PHP, extensões, Composer e assets; o PostgreSQL fica persistido no volume `pgdata`.

Na primeira instalação, alimente o banco com o edital inicial:

```bash
docker compose exec app php artisan db:seed
```

Esse comando executa `BoaViagemCetredeSeeder`. A seed é idempotente e pode ser executada novamente sem duplicar o edital.

```bash
docker compose logs -f app  # acompanhar logs
docker compose down         # parar sem apagar dados
docker compose down -v      # apagar também o banco local
```

As credenciais padrão são `postgres` / `secret`, banco `hipomnema`. Podem ser alteradas no `.env` do Compose com `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` e `POSTGRES_PORT`.

## Primeiro acesso

Na primeira abertura, informe seu nome. Ele fica salvo no banco e aparece na saudação da dashboard. Para alterar depois, use **Editar nome** no cabeçalho da dashboard.

## Importar conteúdo JSON

Abra um tópico em **Árvore & Edital** e clique em **Importar JSON**. Cole um objeto JSON válido no campo **Pacote de Conteúdo**, sem crases ou bloco Markdown.

### Modelo do pacote completo

O JSON do pacote deve ter um objeto na raiz. As quatro chaves são opcionais, mas pelo menos uma precisa conter dados válidos:

| Chave | Tipo | Obrigatório | Conteúdo |
| --- | --- | --- | --- |
| `resumo` | string | não | Texto que será salvo no resumo do tópico. |
| `links` | array | não | Materiais de apoio; cada item precisa de uma URL `http://` ou `https://`. |
| `flashcards` | array | não | Cartões; cada item precisa de pergunta e resposta. |
| `questoes` | array | não | Questões; cada item precisa de enunciado, alternativas e gabarito. |

Exemplo completo:

```json
{
  "resumo": "Resumo do tópico com os conceitos e regras mais importantes.",
  "links": [
    {
      "titulo": "Documentação oficial",
      "url": "https://exemplo.com/documentacao",
      "ordem": 1,
      "etapa": "CONCEITO"
    }
  ],
  "flashcards": [
    {
      "pergunta": "O que é X?",
      "resposta": "X é..."
    }
  ],
  "questoes": [
    {
      "enunciado": "Qual alternativa está correta?",
      "alternativas": {
        "A": "Uma",
        "B": "Duas",
        "C": "Três",
        "D": "Quatro",
        "E": "Cinco"
      },
      "gabarito": "A",
      "comentario": "Explicação da resposta.",
      "dificuldade": "MEDIO",
      "causa_erro_padrao": "PEGADINHA_BANCA",
      "ano": 2026,
      "orgao": "Órgão examinador"
    }
  ]
}
```

#### Estrutura de cada item

- `links`: `titulo` e `url` são os campos canônicos. `titulo` é opcional e, se omitido, a própria URL será usada como título. `ordem` é um inteiro de 1 a 999 e `etapa` pode ser `CONCEITO`, `APROFUNDAMENTO` ou `EXERCICIOS`. Se `etapa` for omitida ou inválida, será usado `CONCEITO`. O alias `title` também é aceito no lugar de `titulo`.
- `flashcards`: `pergunta` e `resposta` são obrigatórios. Os aliases `frente` e `verso` também são aceitos. Itens sem os dois textos são ignorados.
- `questoes`: `enunciado`, `alternativas` e `gabarito` são obrigatórios. `alternativas` é um objeto cujas chaves normalmente são `A`, `B`, `C`, `D` e `E`; são necessárias pelo menos duas alternativas preenchidas. `comentario`, `ano`, `orgao`, `dificuldade` e `causa_erro_padrao` são opcionais. `dificuldade` aceita `FACIL`, `MEDIO` ou `DIFICIL`; se omitida ou inválida, fica `MEDIO`. `causa_erro_padrao` aceita `LACUNA_TEORICA`, `PEGADINHA_BANCA` ou `ATENCAO` e define a opção pré-selecionada na sala de estudo quando a questão for errada. Os aliases `causa_erro` e `causa_raiz` também são aceitos.

O `gabarito` deve corresponder à chave de uma alternativa e é normalizado para maiúsculas. Alternativas vazias são descartadas. Itens incompletos ou inválidos são ignorados; se nenhum item válido restar, a importação é recusada.

O resumo é acrescentado às anotações existentes. Marque **Substituir resumo** para substituir o texto atual. Links duplicados pela mesma URL não são importados. O pacote é processado em uma única transação.

### Importar somente questões

Para importar apenas questões, use **Banco de Questões > Importar JSON**. Nesse caso, a raiz deve ser diretamente um array de objetos de questão, sem a chave `questoes`:

```json
[
  {
    "enunciado": "Qual cláusula filtra grupos?",
    "alternativas": {
      "A": "WHERE",
      "B": "HAVING",
      "C": "ORDER BY"
    },
    "gabarito": "B",
    "comentario": "HAVING filtra o resultado após o agrupamento.",
    "dificuldade": "FACIL",
    "ano": 2026,
    "orgao": "Banca Exemplo"
  }
]
```

O tópico de destino e a banca padrão são escolhidos na tela; por isso, `conhecimento_id` e `banca_id` não fazem parte do JSON colado.

## Comandos úteis

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

## Licença

MIT.
