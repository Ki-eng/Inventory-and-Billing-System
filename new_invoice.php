<?php
require __DIR__ . '/auth/db.php';
require __DIR__ . '/auth/helpers.php';
require_login();

$customers = $pdo->query('SELECT id, name, phone FROM customers ORDER BY name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>New invoice</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/auth/css/auth.css">
  <style>
    .wide { width: 92%; max-width: 1000px; }
    table { width: 100%; border-collapse: collapse; color: #fff; }
    th, td { padding: 8px; border-bottom: 1px solid #555; text-align: left; }
    .row { display: flex; gap: 20px; flex-wrap: wrap; }
    .col { flex: 1; min-width: 300px; }
    #results button { display: block; width: 100%; text-align: left; margin-bottom: 4px; padding: 6px; }
    #results button:disabled { opacity: .5; }
    .total { font-size: 22px; color: #fff; text-align: right; margin: 12px 0; }
    .warn { color: #ffa94d; }
    input[type=number] { width: 70px; }
  </style>
</head>
<body>
  <div class="box wide">
    <h2>New invoice</h2>

    <p style="color:#fff">Customer:
      <select id="customer">
        <option value="">Walk-in customer</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= e($c['id']) ?>"><?= e($c['name']) ?><?= $c['phone'] ? ' (' . e($c['phone']) . ')' : '' ?></option>
        <?php endforeach; ?>
      </select>
      <a href="<?= BASE_URL ?>/customer_form.php">+ New customer</a>
    </p>

    <div class="row">
      <div class="col">
        <h3 style="color:#fff">Find products</h3>
        <input type="text" id="search" placeholder="Search name or SKU..." autocomplete="off" style="width:100%">
        <div id="results" style="margin-top:8px"></div>
      </div>

      <div class="col">
        <h3 style="color:#fff">Cart</h3>
        <p id="emptyCart" style="color:#fff">The cart is empty. Search for a product and click it.</p>
        <table id="cartTable" style="display:none">
          <thead><tr><th>Item</th><th>Price</th><th>Qty</th><th>Total</th><th></th></tr></thead>
          <tbody id="cartRows"></tbody>
        </table>
        <p class="total">Total: PKR <span id="grand">0.00</span></p>
        <p id="notice" class="warn"></p>

        <!-- Saving is built on Day 8. Do not click Save yet. -->
        <form id="saveForm" method="post" action="save_invoice.php">
          <?= csrf_field() ?>
          <input type="hidden" name="customer_id" id="customerField">
          <input type="hidden" name="cart" id="cartField">
          <input type="submit" value="Save invoice">
        </form>
      </div>
    </div>

    <p><a href="<?= BASE_URL ?>/auth/dashboard.php">Dashboard</a></p>
  </div>

<script>
  // Money is kept in whole cents (integers) so there are no floating-point errors.
  const cart = [];   // each item: { id, sku, name, cents, stock, qty }
  const searchEl = document.getElementById('search');
  const resultsEl = document.getElementById('results');
  const rowsEl = document.getElementById('cartRows');
  const tableEl = document.getElementById('cartTable');
  const emptyEl = document.getElementById('emptyCart');
  const grandEl = document.getElementById('grand');
  const noticeEl = document.getElementById('notice');
  let timer = null;

  const money = cents => (cents / 100).toFixed(2);

  function td(text) {
    const el = document.createElement('td');
    el.textContent = text;     // textContent is safe: never runs HTML
    return el;
  }

  function notice(text) {
    noticeEl.textContent = text;
    if (text) setTimeout(() => { noticeEl.textContent = ''; }, 3000);
  }

  // ---------- Search ----------
  async function search() {
    const q = searchEl.value.trim();
    if (q === '') { resultsEl.innerHTML = ''; return; }
    try {
      const res = await fetch('products_data.php?active=1&q=' + encodeURIComponent(q));
      if (!res.ok) return;
      showResults(await res.json());
    } catch (err) { /* ignore network hiccups */ }
  }

  function showResults(products) {
    resultsEl.innerHTML = '';
    if (!products.length) {
      resultsEl.textContent = 'No products found.';
      return;
    }
    products.forEach(p => {
      const btn = document.createElement('button');
      btn.type = 'button';
      const out = Number(p.stock) <= 0;
      btn.textContent = p.name + ' (' + p.sku + ')  PKR ' + Number(p.price).toFixed(2) +
                        '  Stock: ' + p.stock;
      btn.disabled = out;
      btn.addEventListener('click', () => addToCart(p));
      resultsEl.appendChild(btn);
    });
  }

  // ---------- Cart ----------
  function addToCart(p) {
    const stock = Number(p.stock);
    const existing = cart.find(i => i.id === Number(p.id));
    if (existing) {
      if (existing.qty >= existing.stock) { notice('Only ' + existing.stock + ' in stock.'); return; }
      existing.qty++;
    } else {
      cart.push({
        id: Number(p.id), sku: p.sku, name: p.name,
        cents: Math.round(Number(p.price) * 100),
        stock: stock, qty: 1
      });
    }
    renderCart();
  }

  function setQty(item, value) {
    let q = parseInt(value, 10);
    if (isNaN(q) || q < 1) q = 1;
    if (q > item.stock) { q = item.stock; notice('Only ' + item.stock + ' in stock.'); }
    item.qty = q;
    renderCart();
  }

  function removeItem(item) {
    cart.splice(cart.indexOf(item), 1);
    renderCart();
  }

  function renderCart() {
    rowsEl.innerHTML = '';
    let grand = 0;

    cart.forEach(item => {
      const line = item.cents * item.qty;
      grand += line;

      const tr = document.createElement('tr');
      tr.appendChild(td(item.name));
      tr.appendChild(td(money(item.cents)));

      const qtyCell = document.createElement('td');
      const qty = document.createElement('input');
      qty.type = 'number'; qty.min = 1; qty.max = item.stock; qty.value = item.qty;
      qty.addEventListener('change', () => setQty(item, qty.value));
      qtyCell.appendChild(qty);
      tr.appendChild(qtyCell);

      tr.appendChild(td(money(line)));

      const delCell = document.createElement('td');
      const del = document.createElement('button');
      del.type = 'button'; del.textContent = 'X';
      del.addEventListener('click', () => removeItem(item));
      delCell.appendChild(del);
      tr.appendChild(delCell);

      rowsEl.appendChild(tr);
    });

    grandEl.textContent = money(grand);
    tableEl.style.display = cart.length ? 'table' : 'none';
    emptyEl.style.display = cart.length ? 'none' : 'block';
  }

  // ---------- Submit ----------
  document.getElementById('saveForm').addEventListener('submit', ev => {
    if (!cart.length) {
      ev.preventDefault();
      notice('Add at least one product first.');
      return;
    }
    // Send only the id and quantity. The server must look up prices itself.
    document.getElementById('cartField').value =
      JSON.stringify(cart.map(i => ({ id: i.id, qty: i.qty })));
    document.getElementById('customerField').value = document.getElementById('customer').value;
    // Prevent double-clicks from saving twice.
    ev.target.querySelector('input[type=submit]').disabled = true;
  });

  searchEl.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(search, 300); });
  renderCart();
</script>
</body>
</html>