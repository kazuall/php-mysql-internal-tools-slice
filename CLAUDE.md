# Project context

I am a career changer with a Python/DuckDB/Streamlit background. This repository
shows how the same reporting and automation logic can be transferred to plain
PHP/MySQL for classic internal tools.

## Constrained stack

- PHP 8.2 vanilla, MySQL 8 via docker-compose, minimal JavaScript only if needed.
- PDO only. No ORM.
- No Laravel, Symfony, Slim, or Composer unless there is a strong reason.
- No frontend framework. Server-rendered HTML plus minimal CSS.

## How to work with me

- Keep PHP literal and readable. I am still building PHP reflexes.
- If you see a PHP anti-pattern, call it out explicitly.
- Store money as `BIGINT` cents, never as float.
- Use prepared statements everywhere.
- No magic. I want to understand every line before committing it.
- German CSV by default: `;` delimiter, comma decimal separator.
- Use `utf8mb4` everywhere: tables, columns, and PDO connection.

## Privacy

- `data/demo/` contains fake data and is committed.
- `private/` contains real exports and is ignored by Git.
- Never copy real private files into prompts, docs, examples, or commits.
- Any generated example must be fake but plausible.
- For logs or errors involving `private/` paths, show basename only.
- Do not print real transaction descriptions, vendor names, or amounts.

## Not in scope yet

Authentication, framework adoption, PHPUnit tests, CI, deployment, Shopware, and
rewriting existing Python files are out of scope.

No Strategy pattern for importers yet. There is one CSV format for now. Factor it
only when there are two real formats.

## Expected workflow

1. Small change -> local validation -> atomic commit.
2. Keep README current when a project day is completed.
3. One question -> one short answer, not an essay.
