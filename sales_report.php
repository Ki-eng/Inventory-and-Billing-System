<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_role('admin');
date_default_timezone_set('Asia/Karachi');

function ymd(?string $d, string $default): string {
    if ($d) {
        $x = DateTime::createFromFormat('Y-m-d', $d);
        if ($x && $x->format('Y-m-d') === $d) return $d;
    }
    return $default;
}

$from = ymd($_GET['from'] ?? null, date('Y-m-01'));
$to   = ymd($_GET['to'] ?? null, date('Y-m-d'));
if ($from > $to) { [$from, $to] = [$to, $from]; }   // swap if reversed

$start = $from . ' 00:00:00';
$end   = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';

// ---------- CSV export ----------
if (($_GET['export'] ?? '') === '1') {
    $stmt = $pdo->prepare(
        'SELECT i.invoice_no, i.created_at, c.name AS customer_name, u.username AS cashier, i.total
         FROM invoices i
         LEFT JOIN customers c ON c.id = i.customer_id
         JOIN users u ON u.id = i.created_by
         WHERE i.created_at >= ? AND i.created_at < ?
         ORDER BY i.id'
    );
    $stmt->execute([$start, $end]);

    // Stops spreadsheet formulas such as =1+1 from running
    $safe = fn(string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sales-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Invoice', 'Date', 'Customer', 'Cashier', 'Total'], ',', '"', '');
    foreach ($stmt->fetchAll() as $r) {
        fputcsv($out, [
            $r['invoice_no'], $r['created_at'],
            $safe($r['customer_name'] ?? 'Walk-in customer'),
            $safe($r['cashier']), $r['total'],
        ], ',', '"', '');
    }
    fclose($out);
    exit;
}

// ---------- Summary ----------
$stmt = $pdo->prepare(
    'SELECT COUNT(*), COALESCE(SUM(total), 0) FROM invoices WHERE created_at >= ? AND created_at < ?'
);
$stmt->execute([$start, $end]);
[$count, $revenue] = $stmt->fetch(PDO::FETCH_NUM);
$average = $count > 0 ? $revenue / $count : 0;

// ---------- Sales per day ----------
$stmt = $pdo->prepare(
    'SELECT DATE(created_at) AS day, COUNT(*) AS n, SUM(total) AS t
     FROM invoices WHERE created_at >= ? AND created_at < ?
     GROUP BY DATE(created_at) ORDER BY day'
);
$stmt->execute([$start, $end]);
$days = $stmt->fetchAll();

// ---------- Top 10 products ----------
$stmt = $pdo->prepare(
    'SELECT p.sku, p.name, SUM(ii.quantity) AS qty, SUM(ii.line_total) AS revenue
     FROM invoice_items ii
     JOIN invoices i ON i.id = ii.invoice_id
     JOIN products p ON p.id = ii.product_id
     WHERE i.created_at >= ? AND i.created_at < ?
     GROUP BY p.id, p.sku, p.name
     ORDER BY qty DESC, revenue DESC
     LIMIT 10'
);
$stmt->execute([$start, $end]);
$top = $stmt->fetchAll();

$exportUrl = 'sales_report.php?' . http_build_query(['from' => $from, 'to' => $to, 'export' => 1]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sales report</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
  <style>
    .wide { width: 92%; max-width: 1000px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    .num { text-align: right; }
    .stats span { display: inline-block; margin-right: 24px; color: #fff; font-weight: bold; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Sales report</h2>

    <form method="get" action="sales_report.php" style="margin-bottom:15px">
      <input type="date" name="from" value="<?= e($from) ?>">
      <input type="date" name="to" value="<?= e($to) ?>">
      <button type="submit">Show</button>
      <a href="<?= e($exportUrl) ?>">Export CSV</a>
    </form>

    <p class="stats">
      <span>Invoices: <?= e($count) ?></span>
      <span>Revenue: PKR <?= e(number_format((float)$revenue, 2)) ?></span>
      <span>Average: PKR <?= e(number_format((float)$average, 2)) ?></span>
    </p>

    <h3 style="color:#fff">Sales per day</h3>
    <table>
      <tr><th>Date</th><th class="num">Invoices</th><th class="num">Total</th></tr>
      <?php foreach ($days as $d): ?>
        <tr>
          <td><?= e($d['day']) ?></td>
          <td class="num"><?= e($d['n']) ?></td>
          <td class="num"><?= e(number_format((float)$d['t'], 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$days): ?><tr><td colspan="3">No sales in this period.</td></tr><?php endif; ?>
    </table>

    <h3 style="color:#fff">Top products</h3>
    <table>
      <tr><th>SKU</th><th>Product</th><th class="num">Units sold</th><th class="num">Revenue</th></tr>
      <?php foreach ($top as $t): ?>
        <tr>
          <td><?= e($t['sku']) ?></td>
          <td><?= e($t['name']) ?></td>
          <td class="num"><?= e($t['qty']) ?></td>
          <td class="num"><?= e(number_format((float)$t['revenue'], 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="4">No sales in this period.</td></tr><?php endif; ?>
    </table>

    <p><a href="<?= BASE_URL ?>/invoices.php">Invoices</a> |
       <a href="<?= BASE_URL ?>/auth/dashboard.php">Dashboard</a></p>
  </div>
</body>
</html>