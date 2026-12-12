<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('Invalid invoice.');
}

$stmt = $pdo->prepare(
    'SELECT i.id, i.invoice_no, i.total, i.created_at,
            c.name AS customer_name, c.phone AS customer_phone,
            u.username AS cashier
     FROM invoices i
     LEFT JOIN customers c ON c.id = i.customer_id
     JOIN users u ON u.id = i.created_by
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$inv = $stmt->fetch();
if (!$inv) {
    http_response_code(404);
    exit('Invoice not found.');
}

$stmt = $pdo->prepare(
    'SELECT p.sku, p.name, ii.quantity, ii.unit_price, ii.line_total
     FROM invoice_items ii JOIN products p ON p.id = ii.product_id
     WHERE ii.invoice_id = ? ORDER BY ii.id'
);
$stmt->execute([$id]);
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Invoice <?= e($inv['invoice_no']) ?></title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
  <style>
    .wide { width: 90%; max-width: 800px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    .num { text-align: right; }
    @media print {
           body { background: #fff !important; }
           .box { position: static !important; transform: none !important; width: 100% !important;
                  max-width: none !important; background: #fff !important; box-shadow: none !important;
                  padding: 0 !important; }
           .box, .box * { color: #000 !important; }
            th, td { border-bottom: 1px solid #000 !important; }
           .no-print { display: none !important; }
}
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Invoice <?= e($inv['invoice_no']) ?></h2>
    <p style="color:#fff">
      Date: <?= e(date('d M Y, h:i A', strtotime($inv['created_at']))) ?><br>
      Customer: <?= e($inv['customer_name'] ?? 'Walk-in customer') ?><br>
      Cashier: <?= e($inv['cashier']) ?>
    </p>
    <table>
      <tr><th>SKU</th><th>Item</th><th class="num">Qty</th><th class="num">Price</th><th class="num">Total</th></tr>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['sku']) ?></td>
          <td><?= e($it['name']) ?></td>
          <td class="num"><?= e($it['quantity']) ?></td>
          <td class="num"><?= e(number_format((float)$it['unit_price'], 2)) ?></td>
          <td class="num"><?= e(number_format((float)$it['line_total'], 2)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <th colspan="4" class="num">Total (PKR)</th>
        <th class="num"><?= e(number_format((float)$inv['total'], 2)) ?></th>
      </tr>
    </table>
    <p class="no-print">
      <button type="button" onclick="window.print()">Print</button>
      <a href="<?= BASE_URL ?>/new_invoice.php">New invoice</a> |
      <a href="<?= BASE_URL ?>/invoices.php">All invoices</a> |
      <a href="<?= BASE_URL ?>/auth/dashboard.php">Dashboard</a>
    </p>
  </div>
</body>
</html>