<?php
declare(strict_types=1);

/**
 * Classification : applique les règles actives aux transactions `new`.
 *
 * Usage :
 *   php src/classify.php
 *
 * Contrat :
 *   - Lit les règles actives une fois, triées par priority ASC.
 *   - La première règle dont le pattern LIKE matche la description applique son tag.
 *   - status : 'new' -> 'classified'.
 *   - Pas de match : status reste 'new' pour une revue future.
 */

require __DIR__ . '/db.php';

function likePatternMatches(string $pattern, string $description): bool
{
    $quotedPattern = preg_quote($pattern, '/');
    $regexPattern = str_replace(['%', '_'], ['.*', '.'], $quotedPattern);

    return preg_match('/^' . $regexPattern . '$/iu', $description) === 1;
}
// WHY: les règles sont stockées en patterns SQL LIKE parce que c'est lisible en base.
// Pour J3 on les évalue côté PHP : "%" devient "n'importe quel texte" et "_" un caractère.
// TRADE-OFF: lisible pour 12 x 10 checks ; à 100k+ lignes, on passerait à UPDATE JOIN SQL.

$pdo = db();

$rules = $pdo
    ->query(
        'SELECT id, name, pattern, target_tag
         FROM rules
         WHERE active = 1
         ORDER BY priority ASC, id ASC'
    )
    ->fetchAll();
// WHY: les règles sont chargées une seule fois avant la boucle des transactions.
// Le flux reste visible : PHP décide "la première règle qui matche gagne".
// PIÈGE: sans ORDER BY, MySQL peut retourner les lignes dans un ordre non garanti.

$transactions = $pdo
    ->query(
        "SELECT id, description
         FROM transactions
         WHERE status = 'new'
         ORDER BY id ASC"
    )
    ->fetchAll();
// WHY: seules les transactions status='new' sont classifiées.
// Les lignes déjà classified/matched/review ne bougent pas, donc relancer est sûr.

$update = $pdo->prepare(
    "UPDATE transactions
     SET tag = :tag, status = 'classified'
     WHERE id = :id"
);
// WHY: même si tag et id viennent de notre base, l'UPDATE utilise prepare().
// La règle du projet reste simple : toute requête SQL avec valeurs passe par des paramètres.

$classified = 0;
$unmatched = 0;

foreach ($transactions as $transaction) {
    $matchedRule = null;

    foreach ($rules as $rule) {
        if (likePatternMatches($rule['pattern'], $transaction['description'])) {
            $matchedRule = $rule;
            break;
        }
    }
    // WHY: break applique "la première règle gagne".
    // La priorité reste une donnée dans rules.priority, pas une chaîne de if/else cachée en PHP.

    if ($matchedRule === null) {
        $unmatched++;
        continue;
    }

    $update->execute([
        'tag' => $matchedRule['target_tag'],
        'id' => $transaction['id'],
    ]);

    $classified++;
}

echo "Classified: {$classified} | Unmatched: {$unmatched}\n";
