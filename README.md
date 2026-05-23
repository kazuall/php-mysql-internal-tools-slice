# php-mysql-internal-tools-slice

> Ce dépôt contient uniquement des **données de démonstration fictives**.
> Les vrais exports restent dans le dossier local `private/`, ignoré par Git.
> Voir [`docs/privacy.md`](docs/privacy.md).

Slice verticale d'un workflow d'outillage interne en PHP/MySQL :
**import CSV -> stockage MySQL -> classification par règles -> vue HTML -> endpoint REST/JSON**.

Ce projet transpose en PHP/MySQL une logique process/data que je maîtrise déjà
en Python/DuckDB/Streamlit. L'objectif est de matérialiser le même savoir-faire
dans une stack classique d'application web interne : modélisation de processus,
intégrité des données, auditabilité, simplicité défendable.

## Pourquoi cette forme

- **Une fonction end-to-end**, pas un projet large.
- **PHP/MySQL vanilla**, sans framework, lisible et défendable en entretien.
- **Décisions de design explicites** plutôt que sophistication prématurée.

## Stack technique

PHP 8.2 · MySQL 8 via docker-compose · PDO · HTML serveur · pas de Composer

## Séparation public / privé

| Dossier               | Rôle                                  | Committé ? |
|-----------------------|---------------------------------------|------------|
| `data/demo/`          | CSV fictif pour démo et entretien     | oui        |
| `private/inbox/`      | Vrais exports bancaires locaux        | non        |
| `private/evidence/`   | Vrais Belege, PDFs, scans             | non        |
| `private/db_dumps/`   | Snapshots locaux de base              | non        |

Le même code fonctionne sur les données demo et privées. Voir
[`docs/privacy.md`](docs/privacy.md).

## Démarrage rapide

```bash
# 1. Configurer l'environnement local
cp .env.example .env

# 2. Démarrer MySQL
docker compose up -d

# 3. Vérifier que les tables existent
docker exec -it internal_tools_slice_mysql \
  mysql -uapp -papp internal_tools_slice -e "SHOW TABLES;"
# attendu : belege, rules, transaction_matches, transactions

# 4. Importer le CSV demo
php src/import.php data/demo/sample_transactions.csv

# 5. Classifier les transactions
php src/classify.php

# 6. Lancer l'UI web
php -S localhost:8080 -t src/public

# 7. Ouvrir / tester
# http://localhost:8080
# http://localhost:8080/api/transactions.php
# http://localhost:8080/api/transactions.php?status=classified
# http://localhost:8080/api/transaction.php?id=1
```

## Déroulé de démo

```bash
cp .env.example .env
docker compose up -d
docker exec -it internal_tools_slice_mysql mysql -uapp -papp internal_tools_slice -e "SHOW TABLES;"
php src/import.php data/demo/sample_transactions.csv
php src/classify.php
php -S localhost:8080 -t src/public
curl http://localhost:8080/api/transactions.php
```

## Structure du dépôt

```text
php-mysql-internal-tools-slice/
├── docker-compose.yml          MySQL 8 sur le port 3307
├── .env.example
├── schema/
│   ├── 001_init.sql            transactions, rules, belege, transaction_matches
│   ├── 002_seed_rules.sql      10 règles initiales
│   └── 003_add_tag.sql         migration : colonne tag sur transactions
├── data/
│   └── demo/
│       └── sample_transactions.csv   CSV allemand (; et virgule décimale)
├── private/                    ignoré par Git, vrais exports locaux
├── src/
│   ├── db.php                  singleton PDO, ERRMODE_EXCEPTION, utf8mb4
│   ├── import.php              CLI : CSV -> transactions, idempotent
│   ├── classify.php            CLI : rules -> tag + status
│   └── public/
│       ├── index.php           vue HTML
│       └── api/
│           ├── transactions.php   GET JSON liste
│           └── transaction.php    GET JSON détail
├── docs/
│   ├── data-model.md           décisions de design
│   └── privacy.md              politique public/privé
├── CLAUDE.md                   instructions pour Claude Code
└── README.md
```

## Statut

- [x] J1 — Schéma, docker-compose, CSV demo, scaffold, séparation public/privé
- [x] J2 — Implémenter `import.php` : lecture CSV, hash, INSERT idempotent
- [x] J3 — Implémenter `classify.php` : boucle de règles -> tag + status
- [x] J4 — Valider l'UI et les endpoints `api/*` end-to-end
- [x] J5 — Diagramme ER, mise à jour README, cleanup documentation
- [ ] J6–7 — Tampon, revue finale avec Victor, répétition complète de la démo

## Choix défendables

Voir [`docs/data-model.md`](docs/data-model.md) pour le détail :

- Montants en `BIGINT` cents, jamais en `FLOAT`.
- `source_hash` UNIQUE pour rendre l'import idempotent.
- `status` en `ENUM` indexé : machine à états explicite.
- InnoDB + foreign keys : intégrité référentielle réelle.
- `utf8mb4` partout pour les accents et umlauts.
- `tag` ajouté via migration séparée, pas rétrofitté dans `001_init.sql`.
- Patterns SQL `LIKE` évalués côté PHP via regex PCRE dans `classify.php`.

## Réinitialisation

```bash
docker compose down -v
docker compose up -d
```
