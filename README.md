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

O pacote pode conter `resumo`, `links`, `flashcards` e `questoes`:

```json
{
  "resumo": "Resumo do tópico.",
  "links": [{ "titulo": "Documentação", "url": "https://exemplo.com" }],
  "flashcards": [{ "pergunta": "O que é X?", "resposta": "X é..." }],
  "questoes": [{
    "enunciado": "Qual alternativa está correta?",
    "alternativas": { "A": "Uma", "B": "Duas", "C": "Três", "D": "Quatro", "E": "Cinco" },
    "gabarito": "A",
    "comentario": "Explicação da resposta.",
    "ano": 2026,
    "orgao": "Órgão examinador"
  }]
}
```

Todos os campos são opcionais, mas o objeto precisa conter pelo menos um item válido. Links precisam usar `http://` ou `https://`. O resumo é acrescentado às anotações existentes, a menos que **substituir resumo** seja marcado.

Para importar apenas questões, use **Banco de Questões > Importar JSON** e cole um array:

```json
[{"enunciado":"Pergunta","alternativas":{"A":"...","B":"...","C":"...","D":"...","E":"..."},"gabarito":"B","comentario":"Justificativa"}]
```

## Comandos úteis

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

## Licença

MIT.
