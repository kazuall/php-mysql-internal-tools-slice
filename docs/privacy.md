# Privacy

This repository is designed to be safely public on GitHub while still being
useful with real local exports.

It is GDPR-aware: the public repository demonstrates the workflow without
committing real bookkeeping, banking, VAT, vendor, or receipt data.

## Public/private split

- `data/demo/` contains fake sample data and is committed.
- `private/` is ignored by Git and is used for real local files only.
- `.env` is ignored by Git. Use `.env.example` as the committed template.

The same code can run on both sides of the split:

- public demo data for GitHub and interviews;
- real local exports for personal validation;
- no need to commit or paste real financial data.

## Local-only folders

| Content                    | Location             | Committed? |
|----------------------------|----------------------|------------|
| Fake CSV demo data         | `data/demo/`         | yes        |
| Real bank/VAT exports      | `private/inbox/`     | no         |
| Real supporting documents  | `private/evidence/`  | no         |
| Local database dumps       | `private/db_dumps/`  | no         |
| Application code           | `src/`               | yes        |
| Schema and migrations      | `schema/`            | yes        |

## Logging rule

When a path contains `private/`, output should show only the basename and
aggregate counts. It should not print full local paths, transaction
descriptions, vendor names, or amounts from real exports.
