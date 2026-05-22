<?php
declare(strict_types=1);

/**
 * Classification : applique les règles actives aux transactions `new`.
 *
 * Usage :
 *   php src/classify.php
 *
 * Contrat :
 *   - Lit les règles actives, triées par priority ASC.
 *   - Première règle dont le pattern LIKE matche la description = tag appliqué.
 *   - status: 'new' → 'classified'.
 *   - Pas de match = on laisse en 'new' (visible côté review plus tard).
 *
 * À compléter (étape J3) :
 *   - SELECT des règles actives une fois en mémoire.
 *   - SELECT des transactions WHERE status='new'.
 *   - Pour chaque transaction, boucler les règles, UPDATE au premier match.
 *   - Compteur : classified / unmatched.
 *
 * Choix de design à savoir défendre :
 *   - Pourquoi LIKE côté PHP vs LIKE côté SQL ? Lisibilité, pas de problème de perf
 *     à cette échelle (< 10k transactions). Si ça scale : un seul UPDATE JOIN.
 *   - Pourquoi pas regex ? YAGNI. LIKE couvre 95% des besoins comptables.
 */

require __DIR__ . '/db.php';

$pdo = db();

// TODO J3 : implémenter la boucle de classification.

echo "Stub OK — classify ready to be implemented.\n";
