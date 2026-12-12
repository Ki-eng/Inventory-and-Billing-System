<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();
date_default_timezone_set('Asia/Karachi');

class InvoiceException extends Exception {}   // errors safe to show the user

function fail_page(string $message, int $code = 400): void {
    http_response_code($code);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Invoice not saved</title>
      <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
    </head>
    <body>
      <div class="box">
        <h2>Invoice not saved</h2>
        <p class="error"><?= e($message) ?></p>
        <p><a href="<?= BASE_URL ?>/new_invoice.php">Back to new invoice</a></p>
      </div>
    </body>
    </html>
    <?php
    exit;
}

function cents_to_str(int $cents): string {
    return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/new_invoice.php');
    exit;
}
csrf_check();

// ---------- 1. Validate the input shape ----------
$customerId = null;
$rawCustomer = $_POST['customer_id'] ?? '';
if ($rawCustomer !== '') {
    $customerId = filter_var($rawCustomer, FILTER_VALIDATE_INT);
    if ($customerId === false || $customerId < 1) {
        fail_page('Invalid customer.');
    }
}

$cart = json_decode($_POST['cart'] ?? '', true);
if (!is_array($cart) || count($cart) === 0 || count($cart) > 100) {
    fail_page('The cart is empty or invalid.');
}

// Merge duplicate products and validate each line
$wanted = [];   // [product_id => quantity]
foreach ($cart as $line) {
    if (!is_array($line)) {
        fail_page('Invalid cart data.');
    }
    $pid = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT);
    $qty = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT);
    if ($pid === false || $pid < 1 || $qty === false || $qty < 1 || $qty > 10000) {
        fail_page('Invalid cart data.');
    }
    $wanted[$pid] = ($wanted[$pid] ?? 0) + $qty;
}
ksort($wanted);   // lock products in a consistent order (prevents deadlocks)

// ---------- 2. Save everything in ONE transaction ----------
try {
    $pdo->beginTransaction();

    if ($customerId !== null) {
        $stmt = $pdo->prepare('SELECT id FROM customers WHERE id = ?');
        $stmt->execute([$customerId]);
        if (!$stmt->fetch()) {
            throw new InvoiceException('That customer no longer exists.');
        }
    }

    // Lock the product rows and read the REAL price, stock and active flag
    $ids = array_keys($wanted);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT id, name, price, stock, is_active
         FROM products WHERE id IN ($placeholders) ORDER BY id FOR UPDATE"
    );
    $stmt->execute($ids);

    $products = [];
    foreach ($stmt->fetchAll() as $p) {
        $products[(int)$p['id']] = $p;
    }

    $totalCents = 0;
    $lines = [];
    foreach ($wanted as $pid => $qty) {
        if (!isset($products[$pid])) {
            throw new InvoiceException('A product in your cart no longer exists.');
        }
        $p = $products[$pid];
        if (!(int)$p['is_active']) {
            throw new InvoiceException($p['name'] . ' is no longer available.');
        }
        if ((int)$p['stock'] < $qty) {
            throw new InvoiceException(
                'Not enough stock for ' . $p['name'] . '. Available: ' . $p['stock'] . '.'
            );
        }
        $unitCents = (int)round(((float)$p['price']) * 100);
        $lineCents = $unitCents * $qty;
        $totalCents += $lineCents;
        $lines[] = [$pid, $qty, $unitCents, $lineCents];
    }

    // Insert the invoice with a temporary number, then set the real one from its ID
    $pdo->prepare(
        'INSERT INTO invoices (invoice_no, customer_id, created_by, total, created_at)
         VALUES (?, ?, ?, ?, ?)'
    )->execute([
        'TMP-' . bin2hex(random_bytes(6)),
        $customerId,
        $_SESSION['user_id'],
        cents_to_str($totalCents),
        date('Y-m-d H:i:s'),
    ]);
    $invoiceId = (int)$pdo->lastInsertId();
    $invoiceNo = 'INV-' . date('Ymd') . '-' . str_pad((string)$invoiceId, 4, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE invoices SET invoice_no = ? WHERE id = ?')->execute([$invoiceNo, $invoiceId]);

    // Line items and stock deduction
    $itemStmt = $pdo->prepare(
        'INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, line_total)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

    foreach ($lines as [$pid, $qty, $unitCents, $lineCents]) {
        $itemStmt->execute([$invoiceId, $pid, $qty, cents_to_str($unitCents), cents_to_str($lineCents)]);
        $stockStmt->execute([$qty, $pid]);
    }

    $pdo->commit();   // everything becomes permanent at once

} catch (InvoiceException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail_page($ex->getMessage(), 409);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($ex->getMessage());
    fail_page('Something went wrong and the invoice was not saved. No stock was changed.', 500);
}

header('Location: ' . BASE_URL . '/invoice_view.php?id=' . $invoiceId);
exit;