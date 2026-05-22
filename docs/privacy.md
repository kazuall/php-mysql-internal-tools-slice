# Privacy

This repository is designed to be safely **public** on GitHub while
remaining useful on **real local data**.

## Rules

- `data/demo/` contains fake, committed sample data only.
- `private/` is gitignored and never committed.
  - `private/inbox/` — real exports to import locally.
  - `private/evidence/` — supporting documents (Belege).
  - `private/db_dumps/` — local-only database snapshots.
- `.env` is gitignored. Copy `.env.example` to `.env` locally.
- No real transaction descriptions, vendor names or amounts appear in
  commits, README, or docs.

## Why it matters

Bookkeeping data is GDPR-sensitive. A public repository must demonstrate
capability without exposing real financial activity. The same code runs
on demo data (committed) and on local private data (gitignored).

## What goes where

| Content                          | Location          | Committed? |
|----------------------------------|-------------------|------------|
| Fake CSV for interview demo      | `data/demo/`      | yes        |
| Real bank/VAT exports            | `private/inbox/`  | no         |
| Real Belege (PDFs, scans)        | `private/evidence/` | no       |
| Local DB dumps for backup        | `private/db_dumps/` | no       |
| Application code                 | `src/`            | yes        |
| Schema & migrations              | `schema/`         | yes        |
