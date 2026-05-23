# Data model - design decisions

This is a short technical note. Each decision should be explainable in an
interview in two clear sentences.

## Tables

```text
transactions --< transaction_matches >-- belege
rules         independent table, read by classify.php
```

## Decisions

### 1. Amounts as `BIGINT` cents

Money is never stored as `FLOAT` or `DOUBLE`. Binary floating point is not exact
for decimal money values. `DECIMAL(15,2)` would also be acceptable, but `BIGINT`
cents are unambiguous in JSON exports and trivial to handle in PHP arithmetic.

### 2. `source_hash` UNIQUE for idempotent import

`source_hash = SHA256(booking_date | description | amount_cents)`.
Importing the same CSV twice does not create duplicates. No external import
state is needed.

Trade-off: if two real transactions have the same date, description, and amount,
one of them is skipped. That is acceptable for this slice. If needed later, the
CSV line number or another stable bank-side reference can be added to the hash.

### 3. `status` as `ENUM`

Allowed values are `'new'`, `'classified'`, `'matched'`, and `'review'`.
This gives a compact and explicit state machine at database level.

Trade-off: adding a new state requires `ALTER TABLE`. That is acceptable at this
stage because the workflow is intentionally small.

### 4. `rules` separate from `transactions`

Rules can be edited as data without changing PHP code. Active rules are loaded
with `active = 1` and `ORDER BY priority ASC, id ASC`, so "first matching rule
wins" is deterministic.

The patterns stay in SQL `LIKE` format (`%GITHUB%`, `%DHL%`) because they are
easy to read in MySQL. In `classify.php`, they are translated to PCRE regexes in
PHP (`%` -> `.*`, `_` -> `.`). That keeps the J3 implementation explicit and
easy to explain.

Trade-off: this PHP-side loop is intentionally simple for small data volumes. At
100k+ transactions, the next step would be an `UPDATE ... JOIN` on the SQL side
or a dedicated indexing strategy.

### 5. `transaction_matches` instead of a direct foreign key

One transaction can match several receipts, and one receipt can be linked to
several transactions. A many-to-many table keeps this flexible and auditable.

`match_type` records whether a match is `auto` or `manual`. `confidence` stores
the score of an automatic match without hiding the decision.

### 6. InnoDB and foreign keys with `ON DELETE CASCADE`

Deleting a transaction or receipt deletes its match rows as well. This prevents
orphaned match records and keeps referential integrity inside MySQL.

Deletion is not the main workflow, but the rule is explicit and safe for this
small slice.

### 7. `utf8mb4` everywhere

The schema uses `utf8mb4`, and the PDO DSN also sets `charset=utf8mb4`.
This prevents surprises with accents and German umlauts in transaction
descriptions.

## ER diagram

```mermaid
erDiagram
  transactions {
    INT_UNSIGNED id PK
    DATE booking_date
    VARCHAR description
    BIGINT amount_cents
    CHAR currency
    VARCHAR source_file
    CHAR source_hash UK
    ENUM status
    VARCHAR tag
    DATETIME imported_at
  }

  rules {
    INT_UNSIGNED id PK
    VARCHAR name
    VARCHAR pattern
    VARCHAR target_tag
    INT priority
    TINYINT active
  }

  belege {
    INT_UNSIGNED id PK
    VARCHAR beleg_number UK
    DATE beleg_date
    VARCHAR vendor
    BIGINT amount_cents
    VARCHAR file_ref
  }

  transaction_matches {
    INT_UNSIGNED id PK
    INT_UNSIGNED transaction_id FK
    INT_UNSIGNED beleg_id FK
    ENUM match_type
    DECIMAL confidence
    DATETIME created_at
  }

  transactions ||--o{ transaction_matches : "has matches"
  belege ||--o{ transaction_matches : "is matched by"
  rules ||..o{ transactions : "applies tags via script"
```
