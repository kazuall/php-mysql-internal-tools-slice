# php-mysql-internal-tools-slice

## Kurzbeschreibung

Dieses Repository zeigt eine kleine PHP/MySQL-Vertical-Slice für interne Tools:
CSV-Import, MySQL-Speicherung, regelbasierte Klassifikation, HTML-Ansicht und REST/JSON-Endpunkte.

Der öffentliche Teil arbeitet ausschließlich mit fiktiven Demo-Daten. Reale Exporte bleiben lokal im gitignorierten `private/`-Ordner.

Ziel ist es, eine bestehende Python/DuckDB/Streamlit-Prozesslogik in eine klassische PHP/MySQL-Webanwendung zu übertragen.

## What this is

This repository is a small vertical slice of an internal-tools workflow:
**CSV import -> MySQL storage -> rule-based classification -> HTML overview -> REST/JSON endpoints**.

It translates process/data logic from a Python/DuckDB/Streamlit background into
plain PHP/MySQL: data import, persistence, classification, simple server-rendered
HTML, and JSON endpoints.

The repository is meant to be public and reviewable. It uses fake demo data only.
Real local exports stay in `private/`, which is ignored by Git.

## Why this form

- **One end-to-end workflow**, not a broad application.
- **Plain PHP/MySQL**, no framework, readable and defensible.
- **Explicit design decisions** over premature abstraction.

## Tech stack

PHP 8.2 · MySQL 8 via docker-compose · PDO · server-rendered HTML · REST/JSON · no Composer

## Public vs private data

| Folder                | Purpose                              | Committed? |
|-----------------------|--------------------------------------|------------|
| `data/demo/`          | Fake CSV for demo and interview      | yes        |
| `private/inbox/`      | Real local bank/VAT exports          | no         |
| `private/evidence/`   | Real supporting documents            | no         |
| `private/db_dumps/`   | Local database dumps                 | no         |

The same code can run on committed demo data and on real local data. The public
repository never needs real financial exports.

## Quick start

```bash
cp .env.example .env
docker compose up -d
docker exec -it internal_tools_slice_mysql mysql -uapp -papp internal_tools_slice -e "SHOW TABLES;"
php src/import.php data/demo/sample_transactions.csv
php src/classify.php
php -S localhost:8080 -t src/public
curl http://localhost:8080/api/transactions.php
```

Open these URLs after the PHP server is running:

```text
http://localhost:8080
http://localhost:8080/api/transactions.php
http://localhost:8080/api/transactions.php?status=classified
http://localhost:8080/api/transaction.php?id=1
```

## Project structure

```text
php-mysql-internal-tools-slice/
|-- docker-compose.yml          MySQL 8 on port 3307
|-- .env.example
|-- schema/
|   |-- 001_init.sql            transactions, rules, belege, transaction_matches
|   |-- 002_seed_rules.sql      10 initial classification rules
|   `-- 003_add_tag.sql         migration: tag column on transactions
|-- data/
|   `-- demo/
|       `-- sample_transactions.csv   German CSV (; delimiter, comma decimal)
|-- private/                    gitignored, local-only real exports
|-- src/
|   |-- db.php                  PDO singleton, ERRMODE_EXCEPTION, utf8mb4
|   |-- import.php              CLI: CSV -> transactions, idempotent
|   |-- classify.php            CLI: rules -> tag + status
|   `-- public/
|       |-- index.php           HTML overview
|       `-- api/
|           |-- transactions.php   GET JSON list
|           `-- transaction.php    GET JSON detail
|-- docs/
|   |-- data-model.md           design decisions
|   `-- privacy.md              public/private policy
|-- CLAUDE.md                   working instructions for Claude Code
`-- README.md
```

## Status

- [x] J1 - Schema, docker-compose, demo CSV, scaffold, public/private split
- [x] J2 - Implement `import.php`: CSV read, hash, idempotent INSERT
- [x] J3 - Implement `classify.php`: rules loop -> tag + status
- [x] J4 - Validate UI and `api/*` endpoints end-to-end
- [x] J5 - ER diagram, README update, public documentation cleanup
- [ ] J6-7 - Buffer, final review with Victor, full demo rehearsal

## Design decisions

See [`docs/data-model.md`](docs/data-model.md) for the details:

- Money is stored as `BIGINT` cents, never as `FLOAT`.
- `source_hash` is UNIQUE to make CSV import idempotent.
- `status` is an indexed `ENUM`: explicit state machine.
- InnoDB + foreign keys provide real referential integrity.
- `utf8mb4` is used everywhere for accents and umlauts.
- `tag` was introduced through a separate migration, not retrofitted into `001_init.sql`.
- SQL `LIKE` patterns are evaluated in PHP by translating them to PCRE regexes in `classify.php`.

## Reset

```bash
docker compose down -v
docker compose up -d
```
