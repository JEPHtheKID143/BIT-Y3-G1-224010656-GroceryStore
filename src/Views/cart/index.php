<?php use App\Support\{Csrf, View}; ?>
<p class="eyebrow">Shopping</p>
<h1>Your cart</h1>
<?php if (!$cart['lines']): ?>
  <p>Your cart is empty. <a href="<?= url('/products.php') ?>">Browse products</a>.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>Product</th><th>Price</th><th>Quantity</th><th>Line total</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($cart['lines'] as $l): ?>
    <tr>
      <td><?= View::e($l['name']) ?><?php if ($l['insufficient']): ?> <span class="stock low">(only <?= (int)$l['stock'] ?> in stock)</span><?php endif; ?></td>
      <td><?= View::e(View::money($l['price'])) ?> / <?= View::e($l['unit']) ?></td>
      <td>
        <form method="post" action="<?= url('/cart-update.php') ?>" class="inline-form">
          <?= Csrf::field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$l['product_id'] ?>">
          <input class="qty" type="number" name="quantity" min="1" max="99" value="<?= (int)$l['quantity'] ?>" aria-label="Quantity for <?= View::e($l['name']) ?>">
          <button class="button-ghost">Update</button>
        </form>
      </td>
      <td><?= View::e(View::money($l['line_total'])) ?></td>
      <td>
        <form method="post" action="<?= url('/cart-remove.php') ?>" class="inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="product_id" value="<?= (int)$l['product_id'] ?>">
          <button class="button-danger">Remove</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="3" class="right">Total</th><th colspan="2"><?= View::e(View::money($cart['total'])) ?></th></tr></tfoot>
</table>
</div>
<p class="form-actions"><a class="button-ghost" href="<?= url('/products.php') ?>">Continue shopping</a> <a class="button" href="<?= url('/checkout.php') ?>">Checkout</a></p>
<?php endif; ?>
