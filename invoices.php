<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();
date_default_timezone_set('Asia/Karachi');

function ymd(?string $d): string {
    if ($d === null || $d === '') return '';
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return ($x && $x->format('Y-m-d') === $d) ? $d : '';
}

$q    = trim($_GET['q'] ?? '');
$from = ymd($_GET['from'] ?? null);
$to   = ymd($_GET['to'] ?? null);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;

$where = [];
$params = [];
if ($q !== '') {
    $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
    $like = '%' . $safe . '%';
    $where[] = '(i.invoice_no LIKE ? OR c.name LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}
if ($from !== '') {
    $where[] = 'i.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to !== '') {
    $where[] = 'i.created_at < ?';
    $params[] = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM invoices i LEFT JOIN customers c ON c.id = i.customer_id $whereSql"
);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$pages  = max(1, (int)ceil($total / $perPage));
$page   = min($page, $pages);
$offset = ($page - 1) * $perPage;   // both are integers, so safe to place in the SQL

$stmt = $pdo->prepare(
    "SELECT i.id, i.invoice_no, i.total, i.created_at,
            c.name AS customer_name, u.username AS cashier
     FROM invoices i
     LEFT JOIN customers c ON c.id = i.customer_id
     JOIN users u ON u.id = i.created_by
     $whereSql
     ORDER BY i.id DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$invoices = $stmt->fetchAll();

function page_url(int $p): string {
    global $q, $from, $to;
    return 'invoices.php?' . http_build_query(['q' => $q, 'from' => $from, 'to' => $to, 'page' => $p]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Invoices</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
  <style>
    .wide { width: 92%; max-width: 1000px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    .num { text-align: right; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Invoices</h2>

    <form method="get" action="invoices.php" style="margin-bottom:15px">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Invoice no. or customer">
      <input type="date" name="from" value="<?= e($from) ?>">
      <input type="date" name="to" value="<?= e($to) ?>">
      <button type="submit">Filter</button>
      <a href="invoices.php">Reset</a>
    </form>

    <p style="color:#fff"><?= e($total) ?> invoice(s) found</p>

    <table>
      <tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Cashier</th><th class="num">Total</th></tr>
      <?php foreach ($invoices as $inv): ?>
        <tr>
          <td><a href="<?= BASE_URL ?>/invoice_view.php?id=<?= e($inv['id']) ?>"><?= e($inv['invoice_no']) ?></a></td>
          <td><?= e(date('d M Y, h:i A', strtotime($inv['created_at']))) ?></td>
          <td><?= e($inv['customer_name'] ?? 'Walk-in customer') ?></td>
          <td><?= e($inv['cashier']) ?></td>
          <td class="num"><?= e(number_format((float)$inv['total'], 2)) ?></td>
        </tr>
      <?php endforeach; ?>
    </table>

    <p style="color:#fff">
      <?php if ($page > 1): ?><a href="<?= e(page_url($page - 1)) ?>">&laquo; Previous</a><?php endif; ?>
      Page <?= e($page) ?> of <?= e($pages) ?>
      <?php if ($page < $pages): ?><a href="<?= e(page_url($page + 1)) ?>">Next &raquo;</a><?php endif; ?>
    </p>
    <p><a href="<?= BASE_URL ?>/new_invoice.php">New invoice</a> |
       <a href="<?= BASE_URL ?>/auth/dashboard.php">Dashboard</a></p>
  </div>
</body>
</html>