<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$product = ['category_id' => '', 'sku' => '', 'name' => '', 'price' => '', 'stock' => 0, 'reorder_level' => 5];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        http_response_code(404);
        exit('Product not found.');
    }
    $product = $found;
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $sku   = strtoupper(trim($_POST['sku'] ?? ''));
    $name  = trim($_POST['name'] ?? '');
    $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
    $reorder = filter_var($_POST['reorder_level'] ?? '', FILTER_VALIDATE_INT);
    $catRaw = $_POST['category_id'] ?? '';
    $catId  = $catRaw === '' ? null : filter_var($catRaw, FILTER_VALIDATE_INT);

    // Keep what was typed so the form refills after an error
    $product = array_merge($product, [
        'sku' => $sku, 'name' => $name, 'price' => $_POST['price'] ?? '',
        'stock' => $_POST['stock'] ?? '', 'reorder_level' => $_POST['reorder_level'] ?? '',
        'category_id' => $catRaw,
    ]);

    if (!preg_match('/^[A-Z0-9\-]{2,30}$/', $sku)) {
        $error = 'SKU must be 2-30 letters, numbers or dashes.';
    } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
        $error = 'Name must be 2-150 characters.';
    } elseif ($price === false || $price < 0 || $price > 9999999.99) {
        $error = 'Enter a valid price.';
    } elseif ($stock === false || $stock < 0) {
        $error = 'Stock must be a whole number, 0 or more.';
    } elseif ($reorder === false || $reorder < 0) {
        $error = 'Reorder level must be a whole number, 0 or more.';
    } elseif ($catId === false) {
        $error = 'Invalid category.';
    } else {
        $priceStr = number_format($price, 2, '.', '');
        try {
            if ($id) {
                $pdo->prepare(
                    'UPDATE products SET category_id=?, sku=?, name=?, price=?, stock=?, reorder_level=? WHERE id=?'
                )->execute([$catId, $sku, $name, $priceStr, $stock, $reorder, $id]);
            } else {
                $pdo->prepare(
                    'INSERT INTO products (category_id, sku, name, price, stock, reorder_level)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$catId, $sku, $name, $priceStr, $stock, $reorder]);
            }
            header('Location: products.php?msg=saved');
            exit;
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $error = 'That SKU is already used, or the category no longer exists.';
            } else {
                error_log($ex->getMessage());
                $error = 'Could not save. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $id ? 'Edit' : 'Add' ?> product</title>
  <link rel="stylesheet" href="auth/css/auth.css">
</head>
<body>
  <div class="box">
    <h2><?= $id ? 'Edit' : 'Add' ?> product</h2>
    <?php if ($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>

    <form method="post" action="product_form.php<?= $id ? '?id=' . e($id) : '' ?>">
      <?= csrf_field() ?>
      <div class="input-box">
        <input type="text" id="sku" name="sku" required value="<?= e($product['sku']) ?>">
        <label for="sku">SKU (e.g. BEV-001)</label>
      </div>
      <div class="input-box">
        <input type="text" id="name" name="name" required value="<?= e($product['name']) ?>">
        <label for="name">Name</label>
      </div>
      <div class="input-box">
        <input type="text" id="price" name="price" required value="<?= e($product['price']) ?>">
        <label for="price">Price (PKR)</label>
      </div>
      <div class="input-box">
        <input type="text" id="stock" name="stock" required value="<?= e($product['stock']) ?>">
        <label for="stock">Stock quantity</label>
      </div>
      <div class="input-box">
        <input type="text" id="reorder_level" name="reorder_level" required value="<?= e($product['reorder_level']) ?>">
        <label for="reorder_level">Low-stock level</label>
      </div>
      <p style="color:#fff">Category:
        <select name="category_id">
          <option value="">-- none --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= e($c['id']) ?>" <?= (string)$product['category_id'] === (string)$c['id'] ? 'selected' : '' ?>>
              <?= e($c['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </p>
      <input type="submit" value="Save">
    </form>
    <p><a href="products.php">Back to products</a></p>
  </div>
</body>
</html>