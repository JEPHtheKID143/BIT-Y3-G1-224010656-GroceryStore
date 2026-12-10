<?php use App\Support\{Auth, Csrf, View}; $p = $product; $stock = (int)$p['stock']; ?>
<div class="product-detail"><img class="product-detail-photo" src="<?= View::e(product_image($p)) ?>" alt="<?= View::e($p['name']) ?>"><div><p class="eyebrow"><?= View::emoji($p['category']) ?> <?= View::e($p['category']) ?></p>
<h1><?= View::e($p['name']) ?></h1>
<p class="price big"><?= View::e(View::money($p['price'])) ?> <span class="muted">per <?= View::e($p['unit']) ?></span></p>
<p class="stock <?= $stock === 0 ? 'out' : ($stock < 10 ? 'low' : 'ok') ?>">
  <?= $stock === 0 ? 'Out of stock' : "{$stock} {$p['unit']} available" ?>
</p>
<?php if (Auth::isAdmin()): ?><p><a class="button-ghost" href="<?= url('/product-form.php') ?>?id=<?= (int)$p['product_id'] ?>">Edit product</a></p><?php endif; ?>
<?php if (!Auth::isAdmin()): ?>
<form method="post" action="<?= url('/cart-add.php') ?>" class="stack narrow">
  <?= Csrf::field() ?>
  <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
  <label>Quantity
    <input type="number" name="quantity" value="1" min="1" max="99" required>
  </label>
  <button class="button" <?= $stock === 0 ? 'disabled' : '' ?>>Add to cart</button>
</form>
<?php endif; ?>
</div></div><p><a class="button-ghost" href="<?= url('/products.php') ?>">← Back to products</a></p>
