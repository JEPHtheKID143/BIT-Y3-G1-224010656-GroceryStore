<?php use App\Support\{Csrf, Flash, View}; ?>
<p class="eyebrow">Checkout</p>
<h1>Confirm your order</h1>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Product</th><th>Qty</th><th>Line total</th></tr></thead>
  <tbody>
    <?php foreach ($cart['lines'] as $l): ?>
      <tr><td><?= View::e($l['name']) ?></td><td><?= (int)$l['quantity'] ?> <?= View::e($l['unit']) ?></td><td><?= View::e(View::money($l['line_total'])) ?></td></tr>
    <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="2" class="right">Total</th><th><?= View::e(View::money($cart['total'])) ?></th></tr></tfoot>
</table>
</div>
<form method="post" action="<?= url('/checkout-place.php') ?>" class="stack narrow" data-validate>
  <?= Csrf::field() ?>
  <label>Delivery address
    <textarea name="delivery_address" rows="3" required minlength="10" maxlength="255" placeholder="Street, sector, district, landmark…"><?= View::e(Flash::old('delivery_address')) ?></textarea>
  </label>
  <div class="form-actions">
    <a class="button-ghost" href="<?= url('/cart.php') ?>">Back to cart</a>
    <button class="button">Place order</button>
  </div>
  <p class="form-message" aria-live="polite"></p>
</form>
