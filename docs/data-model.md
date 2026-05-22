# Data model — décisions de design

Document court. Chaque décision listée ici doit pouvoir être défendue
en entretien en deux phrases.

## Tables

```
transactions ─┬─< transaction_matches >─ belege
rules         (table indépendante, lue par classify.php)
```

## Décisions

### 1. Montants en `BIGINT` cents

Jamais de `FLOAT` ni `DOUBLE` pour de l'argent : représentation binaire
imprécise (0.1 + 0.2 ≠ 0.3). `DECIMAL(15,2)` aurait été acceptable, mais
les `BIGINT` cents évitent toute ambiguïté à l'export JSON et restent
aritmétiquement triviaux côté PHP.

### 2. `source_hash` UNIQUE → idempotence de l'import

`source_hash = SHA256(booking_date | description | amount_cents)`.
Rejouer l'import du même CSV ne duplique rien. Pas besoin d'état externe.

Limite : si deux transactions réelles ont les trois champs identiques
le même jour, l'une est rejetée. C'est acceptable à cette échelle ; à
défendre comme volontaire, et résoluble en ajoutant un compteur de ligne
au hash si nécessaire plus tard.

### 3. `status` en `ENUM`

`'new' | 'classified' | 'matched' | 'review'`. Machine à états explicite,
stockage compact (1-2 octets), contrôle au niveau base. Coût : ajouter une
valeur = `ALTER TABLE`. Acceptable à ce stade.

### 4. `rules` séparée de `transactions`

Règles éditables sans toucher au code. `priority ASC` + `active=1`.
`LIKE` côté SQL pour rester simple. Si la volumétrie monte, on remplacera
par un `UPDATE ... JOIN` ou un index full-text.

### 5. `transaction_matches` plutôt qu'un FK direct

Une transaction peut matcher plusieurs Belege (avoir fractionné, par
exemple) et inversement. Table de liaison N-N avec `match_type` (`auto`
ou `manual`) et `confidence` (0.000–1.000) pour rendre la décision
auditable.

### 6. InnoDB + FK avec `ON DELETE CASCADE`

Supprimer une transaction ou un Beleg supprime ses matches. Pas de matches
orphelins. Le métier ne se base pas sur la suppression — elle reste rare.

### 7. utf8mb4 partout

Charset table, collation `utf8mb4_unicode_ci`, charset dans le DSN PDO.
Sinon les umlauts (`ä`, `ö`, `ü`, `ß`) cassent silencieusement.

## Schéma ER (à dessiner)

À ajouter avant la fin de la S1 : diagramme Mermaid dans ce fichier.

```mermaid
erDiagram
  transactions ||--o{ transaction_matches : has
  belege       ||--o{ transaction_matches : has
  rules        ||--|| transactions : "applied by classify.php"
```
