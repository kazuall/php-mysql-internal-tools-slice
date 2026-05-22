<?php
declare(strict_types=1);

require __DIR__ . '/../../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_id'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = db();

$stmt = $pdo->prepare("SELECT id, booking_date, description, amount_cents, currency, status, tag, source_file
                       FROM transactions WHERE id = :id");
$stmt->execute([':id' => $id]);
$tx = $stmt->fetch();

if ($tx === false) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found'], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = $pdo->prepare("SELECT m.id, m.match_type, m.confidence,
                              b.id AS beleg_id, b.beleg_number, b.vendor, b.amount_cents AS beleg_amount_cents
                       FROM transaction_matches m
                       JOIN belege b ON b.id = m.beleg_id
                       WHERE m.transaction_id = :id");
$stmt->execute([':id' => $id]);
$matches = $stmt->fetchAll();

echo json_encode([
    'data' => [
        'id'           => (int)$tx['id'],
        'booking_date' => $tx['booking_date'],
        'description'  => $tx['description'],
        'amount_cents' => (int)$tx['amount_cents'],
        'currency'     => $tx['currency'],
        'status'       => $tx['status'],
        'tag'          => $tx['tag'],
        'source_file'  => $tx['source_file'],
        'matches'      => $matches,
    ],
], JSON_UNESCAPED_UNICODE);
