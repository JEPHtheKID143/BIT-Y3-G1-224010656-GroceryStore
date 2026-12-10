<?php use App\Support\View; $p = $stats['products']; $o = $stats['orders']; ?>
<p class="eyebrow">Admin overview</p>
<h1>Dashboard</h1>
<p id="async-status" class="muted" aria-live="polite"></p>
<section class="card-grid">
  <article class="card"><span class="eyebrow">Products</span><h2 data-stat="products"><?= (int)$p['total'] ?></h2></article>
  <article class="card"><span class="eyebrow">Out of stock</span><h2 data-stat="out_of_stock"><?= (int)$p['out_of_stock'] ?></h2></article>
  <article class="card"><span class="eyebrow">Low stock (&lt;10)</span><h2 data-stat="low_stock"><?= (int)$p['low_stock'] ?></h2></article>
  <article class="card"><span class="eyebrow">Orders</span><h2 data-stat="orders"><?= (int)$o['total'] ?></h2></article>
  <article class="card"><span class="eyebrow">Pending orders</span><h2 data-stat="pending"><?= (int)$o['pending'] ?></h2></article>
  <article class="card"><span class="eyebrow">Revenue (excl. cancelled)</span><h2><span data-stat="revenue"><?= View::e(number_format((float)$o['revenue'], 0)) ?></span> RWF</h2></article>
  <article class="card"><span class="eyebrow">Users</span><h2 data-stat="users"><?= (int)$stats['users'] ?></h2></article>
</section>

<h2 class="section-title">Restock needed</h2>
<?php if (!$low): ?><p>All products are well stocked.</p><?php else: ?>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Product</th><th>Stock</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($low as $r): ?>
    <tr><td><?= View::e($r['name']) ?></td>
        <td><span class="stock <?= (int)$r['stock'] === 0 ? 'out' : 'low' ?>"><?= (int)$r['stock'] ?> <?= View::e($r['unit']) ?></span></td>
        <td><a class="button-ghost" href="<?= url('/product-form.php') ?>?id=<?= (int)$r['product_id'] ?>">Edit</a></td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
<?php $scripts = ['dashboard.js']; ?>
