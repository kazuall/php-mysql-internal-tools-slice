# Project context

Je suis Quereinsteiger, fond Python/DuckDB/Streamlit. Je porte ma logique
de reporting/automatisation vers PHP/MySQL pour démontrer le transfert
sur le stack des outils internes classiques.

## Stack contraint

- PHP 8.2 vanilla, MySQL 8 (via docker-compose), JS minimal au besoin.
- PDO uniquement, pas d'ORM.
- Pas de Laravel, pas de Symfony, pas de Composer sauf nécessité absolue.
- Pas de framework front. HTML serveur + un peu de CSS.

## Comment travailler avec moi

- Reste littéral en PHP — je n'ai pas encore les réflexes du langage.
- Si tu vois un anti-pattern PHP, dis-le explicitement.
- Argent toujours en BIGINT cents, jamais en float.
- Prepared statements toujours.
- Pas de "magic" — je veux comprendre chaque ligne avant de l'écrire.
- CSV allemand par défaut : séparateur `;`, virgule décimale.
- Encoding utf8mb4 partout (table, colonne, connexion).

## Privacy (important)

- `data/demo/` : fake data, committed.
- `private/` : real exports, gitignored, **jamais** copiés dans la conversation,
  jamais résumés dans le README, jamais inclus dans des examples.
- Si tu génères un example, c'est toujours du fake plausible.
- Logs et messages d'erreur sur des chemins `private/` : basename only,
  pas de description de transaction réelle.

## Ce qu'on ne fait PAS encore

Auth, framework, tests PHPUnit, CI, déploiement, Shopware,
réécriture des fichiers Python existants. Pas non plus de Strategy pattern
sur les importers : un seul format pour l'instant, on factorisera le jour
où on a deux cas réels.

## Workflow attendu

1. Petit changement → je teste localement → commit atomique.
2. README à jour à chaque jour qui finit.
3. Une question = une réponse courte, pas un essai.
