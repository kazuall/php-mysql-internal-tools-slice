<?php
declare(strict_types=1);

require __DIR__ . '/../../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$status = $_GET['status'] ?? null;
$allowed = ['new', 'classified', 'matched', 'review'];

if ($status !== null && !in_array($status, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_status'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = db();

if ($status === null) {
    $stmt = $pdo->query("SELECT id, booking_date, description, amount_cents, currency, status, tag
                         FROM transactions
                         ORDER BY booking_date DESC, id DESC
                         LIMIT 500");
} else {
    $stmt = $pdo->prepare("SELECT id, booking_date, description, amount_cents, currency, status, tag
                           FROM transactions
                           WHERE status = :s
                           ORDER BY booking_date DESC, id DESC
                           LIMIT 500");
    $stmt->execute([':s' => $status]);
}

$rows = array_map(static function (array $r): array {
    return [
        'id'           => (int)$r['id'],
        'booking_date' => $r['booking_date'],
        'description'  => $r['description'],
        'amount_cents' => (int)$r['amount_cents'],
        'currency'     => $r['currency'],
        'status'       => $r['status'],
        'tag'          => $r['tag'],
    ];
}, $stmt->fetchAll());

echo json_encode(['data' => $rows, 'count' => count($rows)], JSON_UNESCAPED_UNICODE);
