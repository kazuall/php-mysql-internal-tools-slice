<?php
declare(strict_types=1);

require __DIR__ . '/../db.php';

$pdo = db();

$status = $_GET['status'] ?? null;
$allowed = ['new', 'classified', 'matched', 'review'];

if ($status !== null && !in_array($status, $allowed, true)) {
    http_response_code(400);
    echo "Invalid status";
    exit;
}

if ($status === null) {
    $stmt = $pdo->query("SELECT id, booking_date, description, amount_cents, status, tag
                         FROM transactions
                         ORDER BY booking_date DESC, id DESC
                         LIMIT 200");
} else {
    $stmt = $pdo->prepare("SELECT id, booking_date, description, amount_cents, status, tag
                           FROM transactions
                           WHERE status = :s
                           ORDER BY booking_date DESC, id DESC
                           LIMIT 200");
    $stmt->execute([':s' => $status]);
}
$rows = $stmt->fetchAll();

function fmt_amount(int $cents): string {
    $sign = $cents < 0 ? '-' : '';
    $abs  = abs($cents);
    return sprintf('%s%d,%02d', $sign, intdiv($abs, 100), $abs % 100);
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?><!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<title>Transactions — nomos-slice</title>
<style>
  body { font-family: -apple-system, system-ui, sans-serif; margin: 2rem; color: #111; }
  h1 { font-weight: 500; margin-bottom: 0.5rem; }
  .filters { margin-bottom: 1rem; font-size: 0.9rem; }
  .filters a { margin-right: 0.75rem; color: #444; text-decoration: none; }
  .filters a.active { font-weight: 600; color: #000; }
  table { border-collapse: collapse; width: 100%; font-size: 0.9rem; }
  th, td { padding: 0.5rem 0.75rem; border-bottom: 1px solid #eee; text-align: left; }
  th { background: #fafafa; font-weight: 600; }
  td.amount { text-align: right; font-variant-numeric: tabular-nums; }
  .badge { display: inline-block; padding: 0.1rem 0.5rem; border-radius: 3px; font-size: 0.75rem; }
  .badge.new        { background: #eee;     color: #555; }
  .badge.classified { background: #e0f0ff;  color: #0a4a8a; }
  .badge.matched    { background: #e0f7e6;  color: #0a6a2a; }
  .badge.review     { background: #fff0d0;  color: #8a5a0a; }
  .empty { color: #888; padding: 2rem 0; }
</style>
</head>
<body>
<h1>Transactions</h1>
<div class="filters">
  Filter:
  <a href="?"            class="<?= $status === null         ? 'active' : '' ?>">All</a>
  <a href="?status=new"        class="<?= $status === 'new'        ? 'active' : '' ?>">New</a>
  <a href="?status=classified" class="<?= $status === 'classified' ? 'active' : '' ?>">Classified</a>
  <a href="?status=matched"    class="<?= $status === 'matched'    ? 'active' : '' ?>">Matched</a>
  <a href="?status=review"     class="<?= $status === 'review'     ? 'active' : '' ?>">Review</a>
</div>

<?php if (count($rows) === 0): ?>
  <div class="empty">No transactions. Run <code>php src/import.php data/sample_transactions.csv</code>.</div>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Description</th>
        <th>Tag</th>
        <th>Status</th>
        <th style="text-align:right">Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= h($r['booking_date']) ?></td>
          <td><?= h($r['description']) ?></td>
          <td><?= h((string)($r['tag'] ?? '')) ?></td>
          <td><span class="badge <?= h($r['status']) ?>"><?= h($r['status']) ?></span></td>
          <td class="amount"><?= h(fmt_amount((int)$r['amount_cents'])) ?> EUR</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>
</body>
</html>
