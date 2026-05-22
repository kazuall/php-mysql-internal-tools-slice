# php-mysql-internal-tools-slice

> ⚠️ This repo contains only **fake demo data**. Real exports stay in
> the local-only `private/` folder, which is gitignored.
> See [`docs/privacy.md`](docs/privacy.md).

Vertical slice of an internal-tools workflow in PHP/MySQL:
**CSV import → MySQL storage → rule-based classification → HTML overview → REST/JSON endpoint**.

This is a transposition in PHP/MySQL of process/data logic I maintain
in Python/DuckDB/Streamlit. The point is to materialize the same
craft — process modelling, data integrity, auditability — in the stack
used for classic internal web applications.

## Why this form

- **One end-to-end function**, not a wide project.
- **Plain PHP/MySQL**, no framework — readable and defensible.
- **Explicit design decisions** (see `docs/data-model.md`) over sophistication.

## Stack

PHP 8.2 · MySQL 8 (docker-compose) · PDO · server-rendered HTML · no Composer

## Public / private split

| Folder                | Purpose                              | Committed? |
|-----------------------|--------------------------------------|------------|
| `data/demo/`          | Fake CSV for demo & interview        | yes        |
| `private/inbox/`      | Real exports (local only)            | no         |
| `private/evidence/`   | Real Belege (PDFs, scans)            | no         |
| `private/db_dumps/`   | Local DB snapshots                   | no         |

The same code runs on both. See `docs/privacy.md`.

## Quick start

```bash
# 1. Configure local env
cp .env.example .env

# 2. Start MySQL (schema/*.sql is auto-applied in order on first boot)
docker compose up -d

# 3. Sanity check
docker exec -it internal_tools_slice_mysql \
  mysql -uapp -papp internal_tools_slice -e "SHOW TABLES;"
# expected: belege, rules, transaction_matches, transactions

# 4. Import demo CSV
php src/import.php data/demo/sample_transactions.csv

# 5. Classify
php src/classify.php

# 6. Run the web UI
php -S localhost:8080 -t src/public

# 7. Visit
# http://localhost:8080
# http://localhost:8080/api/transactions.php
# http://localhost:8080/api/transactions.php?status=classified
# http://localhost:8080/api/transaction.php?id=1
```

## Repo layout

```
php-mysql-internal-tools-slice/
├── docker-compose.yml          MySQL 8 on port 3307
├── .env.example
├── schema/
│   ├── 001_init.sql            transactions, rules, belege, transaction_matches
│   ├── 002_seed_rules.sql      10 initial rules
│   └── 003_add_tag.sql         later migration: tag column on transactions
├── data/
│   └── demo/
│       └── sample_transactions.csv   German CSV (; delimiter, comma decimal)
├── private/                    gitignored — real exports stay here
├── src/
│   ├── db.php                  PDO singleton, ERRMODE_EXCEPTION, utf8mb4
│   ├── import.php              CLI: CSV → transactions (idempotent)
│   ├── classify.php            CLI: rules → tag + status
│   └── public/
│       ├── index.php           HTML overview
│       └── api/
│           ├── transactions.php   GET JSON list
│           └── transaction.php    GET JSON detail
├── docs/
│   ├── data-model.md           Design decisions
│   └── privacy.md              Public/private policy
├── CLAUDE.md                   Instructions for Claude Code
└── README.md
```

## Status

- [x] J1 — Schema, docker-compose, demo CSV, scaffolding, public/private split
- [ ] J2 — Implement `import.php` (CSV read, hash, idempotent INSERT)
- [ ] J3 — Implement `classify.php` (rules loop → tag + status)
- [ ] J4 — Validate `api/*` endpoints end-to-end
- [ ] J5 — Polish `index.php`, badges, filters
- [ ] J6–7 — Finalize `docs/data-model.md`, ER diagram (Mermaid), README

## Defensible design choices

See `docs/data-model.md` for the reasoning behind:
- Money as `BIGINT` cents, never float.
- `source_hash` UNIQUE for idempotent import.
- `status` as an indexed ENUM: explicit state machine.
- InnoDB + FK: real referential integrity.
- utf8mb4 everywhere for umlauts and accents.
- `tag` introduced via a later migration, not retro-fitted into `001`.

## Reset

```bash
docker compose down -v   # drops the MySQL volume too
docker compose up -d     # re-applies all schema/*.sql in order
```
