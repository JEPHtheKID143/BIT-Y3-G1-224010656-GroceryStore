<?php use App\Support\{Auth, Csrf, View};
$id = (int)$p['product_id']; $stock = (int)$p['stock']; $admin = Auth::isAdmin(); ?>
<article class="card product-card" data-id="<?= $id ?>">
  <a class="product-photo" href="<?= url('/product-show.php') ?>?id=<?= $id ?>"><img src="<?= View::e(product_image($p)) ?>" alt="<?= View::e($p['name']) ?>" loading="lazy"></a>
  <span class="eyebrow"><?= View::e($p['category']) ?></span>
  <h2><a href="<?= url('/product-show.php') ?>?id=<?= $id ?>"><?= View::e($p['name']) ?></a></h2>
  <p class="price"><?= View::e(View::money($p['price'])) ?> <span class="muted">/ <?= View::e($p['unit']) ?></span></p>
  <p class="stock <?= $stock === 0 ? 'out' : ($stock < 10 ? 'low' : 'ok') ?>">
    <?= $stock === 0 ? 'Out of stock' : ($stock < 10 ? "Only {$stock} left" : "In stock ({$stock})") ?>
  </p>
  <div class="card-actions">
    <?php if ($admin): ?>
      <a class="button-ghost" href="<?= url('/product-form.php') ?>?id=<?= $id ?>">Edit</a>
      <form method="post" action="<?= url('/product-delete.php') ?>" data-confirm="Delete this product?" class="inline">
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="button-danger js-delete-product" data-id="<?= $id ?>">Delete</button>
      </form>
    <?php else: ?>
      <form method="post" action="<?= url('/cart-add.php') ?>" class="inline">
        <?= Csrf::field() ?>
        <input type="hidden" name="product_id" value="<?= $id ?>">
        <input type="hidden" name="quantity" value="1">
        <button class="button js-add-cart" data-id="<?= $id ?>" <?= $stock === 0 ? 'disabled' : '' ?>>Add to cart</button>
      </form>
    <?php endif; ?>
  </div>
</article>
