<?php
if (PHP_SAPI !== 'cli') exit('Run this from the command line.');
require __DIR__ . '/auth/db.php';
date_default_timezone_set('Asia/Karachi');

if ((int)$pdo->query('SELECT COUNT(*) FROM invoices')->fetchColumn() > 0) {
    exit("Invoices already exist. Refusing to add demo data.\n");
}
$userId = $pdo->query("SELECT id FROM users ORDER BY role = 'admin' DESC, id LIMIT 1")->fetchColumn();
if (!$userId) exit("Register a user first.\n");

$cats = ['Beverages', 'Snacks', 'Stationery'];
$products = [   // sku, name, category index, price, reorder level
    ['BEV-001', 'Mineral Water 1.5L', 0, 90,  20], ['BEV-002', 'Cola 500ml', 0, 120, 20],
    ['BEV-003', 'Orange Juice 1L', 0, 280, 10],    ['SNK-001', 'Potato Chips', 1, 60, 25],
    ['SNK-002', 'Chocolate Bar', 1, 150, 15],      ['SNK-003', 'Biscuits Pack', 1, 80, 20],
    ['STA-001', 'Notebook A4', 2, 220, 10],        ['STA-002', 'Ball Pen (Blue)', 2, 30, 30],
    ['STA-003', 'Marker Set', 2, 450, 5],          ['STA-004', 'Stapler', 2, 350, 5],
];
$customers = [['Ali Raza', '0300-1000001'], ['Sara Khan', '0300-1000002'],
              ['Hamza Sheikh', '0300-1000003'], ['Ayesha Malik', '0300-1000004']];

$pdo->beginTransaction();

foreach ($cats as $c) {
    $pdo->prepare('INSERT IGNORE INTO categories (name) VALUES (?)')->execute([$c]);
}
$catIds = [];
foreach ($cats as $i => $c) {
    $s = $pdo->prepare('SELECT id FROM categories WHERE name = ?');
    $s->execute([$c]);
    $catIds[$i] = (int)$s->fetchColumn();
}
foreach ($products as $p) {
    $pdo->prepare(
        'INSERT IGNORE INTO products (category_id, sku, name, price, stock, reorder_level)
         VALUES (?, ?, ?, ?, 300, ?)'
    )->execute([$catIds[$p[2]], $p[0], $p[1], number_format($p[3], 2, '.', ''), $p[4]]);
}
foreach ($customers as $c) {
    $pdo->prepare('INSERT INTO customers (name, phone) VALUES (?, ?)')->execute($c);
}

$prod = $pdo->query('SELECT id, price FROM products WHERE sku REGEXP "^(BEV|SNK|STA)-"')->fetchAll();
$custIds = $pdo->query('SELECT id FROM customers ORDER BY id DESC LIMIT 4')->fetchAll(PDO::FETCH_COLUMN);

$n = 0;
for ($d = 30; $d >= 0; $d--) {
    $day = date('Y-m-d', strtotime("-$d days"));
    for ($k = random_int(1, 3); $k > 0; $k--) {
        $when = sprintf('%s %02d:%02d:%02d', $day, random_int(10, 20), random_int(0, 59), random_int(0, 59));
        $cust = random_int(1, 100) <= 70 ? $custIds[array_rand($custIds)] : null;

        $picked = (array)array_rand($prod, random_int(1, 4));
        $lines = [];
        $total = 0;
        foreach ($picked as $idx) {
            $qty = random_int(1, 3);
            $unit = (int)round((float)$prod[$idx]['price'] * 100);
            $lines[] = [$prod[$idx]['id'], $qty, $unit];
            $total += $unit * $qty;
        }
        $fmt = fn(int $c): string => sprintf('%d.%02d', intdiv($c, 100), $c % 100);

        $pdo->prepare(
            'INSERT INTO invoices (invoice_no, customer_id, created_by, total, created_at) VALUES (?, ?, ?, ?, ?)'
        )->execute(['TMP-' . bin2hex(random_bytes(6)), $cust, $userId, $fmt($total), $when]);
        $iid = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE invoices SET invoice_no = ? WHERE id = ?')
            ->execute(['INV-' . date('Ymd', strtotime($day)) . '-' . str_pad((string)$iid, 4, '0', STR_PAD_LEFT), $iid]);

        foreach ($lines as [$pid, $qty, $unit]) {
            $pdo->prepare(
                'INSERT INTO invoice_items (invoice_id, product_id, quantity, unit_price, line_total) VALUES (?, ?, ?, ?, ?)'
            )->execute([$iid, $pid, $qty, $fmt($unit), $fmt($unit * $qty)]);
            $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?')->execute([$qty, $pid]);
        }
        $n++;
    }
}
$pdo->commit();
echo "Created $n demo invoices.\n";