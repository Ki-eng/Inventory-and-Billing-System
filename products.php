<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();
$isAdmin = ($_SESSION['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Products</title>
  <link rel="stylesheet" href="auth/css/auth.css">
  <style>
    .wide { width: 90%; max-width: 1000px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    .low { color: #ffa94d; font-weight: bold; }
    .inactive { opacity: 0.5; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>Products</h2>
    <?php if (($_GET['msg'] ?? '') === 'saved'): ?><p class="ok">Product saved.</p><?php endif; ?>

    <p>
      <input type="text" id="search" placeholder="Search name or SKU..." autocomplete="off">
      <label style="color:#fff"><input type="checkbox" id="lowOnly"> Low stock only</label>
      <?php if ($isAdmin): ?> | <a href="product_form.php">Add product</a><?php endif; ?>
    </p>

    <table>
      <thead>
        <tr><th>SKU</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><?php if ($isAdmin): ?><th>Action</th><?php endif; ?></tr>
      </thead>
      <tbody id="rows"></tbody>
    </table>
    <p id="empty" style="color:#fff; display:none">No products found.</p>
    <p><a href="categories.php">Categories</a> | <a href="auth/dashboard.php">Dashboard</a></p>
  </div>

  <script>
    const IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
    const CSRF = <?= json_encode(csrf_token()) ?>;
    const rowsEl = document.getElementById('rows');
    const emptyEl = document.getElementById('empty');
    const searchEl = document.getElementById('search');
    const lowEl = document.getElementById('lowOnly');
    let timer = null;

    function cell(text, className) {
      const td = document.createElement('td');
      td.textContent = text;            // textContent = safe, never runs HTML
      if (className) td.className = className;
      return td;
    }

    function render(products) {
      rowsEl.innerHTML = '';
      emptyEl.style.display = products.length ? 'none' : 'block';

      products.forEach(p => {
        const tr = document.createElement('tr');
        if (p.is_active === '0' || p.is_active === 0) tr.className = 'inactive';

        const isLow = Number(p.stock) <= Number(p.reorder_level);
        tr.appendChild(cell(p.sku));
        tr.appendChild(cell(p.name));
        tr.appendChild(cell(p.category || '-'));
        tr.appendChild(cell(Number(p.price).toFixed(2)));
        tr.appendChild(cell(p.stock, isLow ? 'low' : ''));

        if (IS_ADMIN) {
          const td = document.createElement('td');
          const edit = document.createElement('a');
          edit.href = 'product_form.php?id=' + encodeURIComponent(p.id);
          edit.textContent = 'Edit';
          td.appendChild(edit);
          td.appendChild(document.createTextNode(' '));

          const btn = document.createElement('button');
          btn.textContent = Number(p.is_active) ? 'Deactivate' : 'Activate';
          btn.addEventListener('click', () => toggle(p.id));
          td.appendChild(btn);
          tr.appendChild(td);
        }
        rowsEl.appendChild(tr);
      });
    }

    async function load() {
      const url = 'products_data.php?q=' + encodeURIComponent(searchEl.value) +
                  (lowEl.checked ? '&low=1' : '');
      try {
        const res = await fetch(url);
        if (!res.ok) return;
        render(await res.json());
      } catch (err) { /* ignore network hiccups */ }
    }

    async function toggle(id) {
      const body = new URLSearchParams({ id: id, csrf: CSRF });
      await fetch('product_toggle.php', { method: 'POST', body: body });
      load();
    }

    // Wait 300 ms after the last keystroke before searching ("debounce")
    searchEl.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(load, 300);
    });
    lowEl.addEventListener('change', load);
    lowEl.checked = <?= (($_GET['low'] ?? '') === '1') ? 'true' : 'false' ?>;
    load();
  </script>
</body>
</html>