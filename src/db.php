<?php
declare(strict_types=1);

/**
 * Connexion PDO centralisée.
 * Hardening minimal mais réel :
 *   - ERRMODE_EXCEPTION : on ne débogue pas à l'aveugle.
 *   - utf8mb4 dans le DSN : umlauts safe dès la connexion.
 *   - FETCH_ASSOC par défaut : pas de tableaux en double (assoc + num).
 *   - EMULATE_PREPARES = false : vraies prepared statements côté serveur.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3307';
    $name = getenv('DB_NAME') ?: 'internal_tools_slice';
    $user = getenv('DB_USER') ?: 'app';
    $pass = getenv('DB_PASS') ?: 'app';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}
