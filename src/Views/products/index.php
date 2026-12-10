<?php use App\Support\{Auth, View}; ?>
<p class="eyebrow">Catalogue</p>
<h1>Products</h1>

<form method="get" action="<?= url('/products.php') ?>" class="toolbar" id="product-filter">
  <input id="product-search" type="search" name="q" placeholder="Search products…" value="<?= View::e($q) ?>" aria-label="Search products">
  <select id="category-filter" name="category" aria-label="Filter by category">
    <option value="">All categories</option>
    <?php foreach ($categories as $c): ?>
      <option <?= $category === $c ? 'selected' : '' ?>><?= View::e($c) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="button">Filter</button>
  <?php if (Auth::isAdmin()): ?><a class="button" href="<?= url('/product-form.php') ?>">+ New product</a><?php endif; ?>
  <p class="count">Showing <strong id="product-count"><?= count($products) ?></strong> product(s)</p>
</form>
<p id="async-status" class="muted" aria-live="polite"></p>

<section id="product-grid" class="card-grid"
         data-admin="<?= Auth::isAdmin() ? '1' : '0' ?>">
  <?php foreach ($products as $p): View::partial('partials/product-card', ['p' => $p]); endforeach; ?>
  <?php if (!$products): ?><p>No products match your search.</p><?php endif; ?>
</section>
<?php $scripts = ['products-live.js']; ?>
