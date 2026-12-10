<?php use App\Models\Order; use App\Support\{Auth, Csrf, View};
$oid = (int)$order['order_id']; $admin = Auth::isAdmin(); $pending = $order['status'] === 'Pending';
$next = Order::TRANSITIONS[$order['status']] ?? []; ?>
<p class="eyebrow">Order</p>
<div class="receipt-actions">
  <a class="button" href="<?= url('/order-receipt.php') ?>?id=<?= $oid ?>&amp;type=receipt">Download receipt (PDF)</a>
  <a class="button-ghost" href="<?= url('/order-receipt.php') ?>?id=<?= $oid ?>&amp;type=invoice">Download invoice (PDF)</a>
</div>
<h1>Order #<?= $oid ?> <span class="status s-<?= View::e(strtolower($order['status'])) ?>"><?= View::e($order['status']) ?></span></h1>
<p class="meta">
  <strong>Customer:</strong> <?= View::e($order['username']) ?><br>
  <strong>Placed:</strong> <?= View::e(substr((string)$order['order_date'], 0, 16)) ?><br>
  <strong>Deliver to:</strong> <?= View::e($order['delivery_address']) ?>
</p>

<div class="table-wrap">
<table class="table">
  <thead><tr><th>Product</th><th>Unit price</th><th>Quantity</th><th>Line total</th><?php if ($admin && $pending): ?><th></th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($items as $i): ?>
    <tr>
      <td><?= View::e($i['name']) ?></td>
      <td><?= View::e(View::money($i['unit_price'])) ?></td>
      <?php if ($admin && $pending): ?>
        <td>
          <form method="post" action="<?= url('/order-item-update.php') ?>" class="inline-form">
            <?= Csrf::field() ?>
            <input type="hidden" name="order_id" value="<?= $oid ?>">
            <input type="hidden" name="item_id" value="<?= (int)$i['item_id'] ?>">
            <input class="qty" type="number" name="quantity" min="1" max="99" value="<?= (int)$i['quantity'] ?>" aria-label="Quantity">
            <button class="button-ghost">Update</button>
          </form>
        </td>
      <?php else: ?>
        <td><?= (int)$i['quantity'] ?> <?= View::e($i['unit']) ?></td>
      <?php endif; ?>
      <td><?= View::e(View::money($i['line_total'])) ?></td>
      <?php if ($admin && $pending): ?>
        <td>
          <form method="post" action="<?= url('/order-item-remove.php') ?>" data-confirm="Remove this line?" class="inline">
            <?= Csrf::field() ?>
            <input type="hidden" name="order_id" value="<?= $oid ?>">
            <input type="hidden" name="item_id" value="<?= (int)$i['item_id'] ?>">
            <button class="button-danger">Remove</button>
          </form>
        </td>
      <?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
  <tfoot><tr><th colspan="3" class="right">Total</th><th<?= $admin && $pending ? ' colspan="2"' : '' ?>><?= View::e(View::money($order['total'])) ?></th></tr></tfoot>
</table>
</div>

<?php if ($admin && $pending): ?>
<h2 class="section-title">Add a line</h2>
<form method="post" action="<?= url('/order-item-add.php') ?>" class="toolbar">
  <?= Csrf::field() ?>
  <input type="hidden" name="order_id" value="<?= $oid ?>">
  <select name="product_id" aria-label="Product">
    <?php foreach ($products as $p): ?>
      <option value="<?= (int)$p['product_id'] ?>"><?= View::e($p['name']) ?> (<?= (int)$p['stock'] ?> in stock)</option>
    <?php endforeach; ?>
  </select>
  <input class="qty" type="number" name="quantity" min="1" max="99" value="1" aria-label="Quantity">
  <button class="button">Add line</button>
</form>
<?php endif; ?>

<?php if ($admin): ?>
<h2 class="section-title">Manage order</h2>
<div class="toolbar">
  <?php if ($next): ?>
  <form method="post" action="<?= url('/order-status.php') ?>" class="inline-form">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $oid ?>">
    <select name="status" aria-label="New status">
      <?php foreach ($next as $s): ?><option><?= View::e($s) ?></option><?php endforeach; ?>
    </select>
    <button class="button">Change status</button>
  </form>
  <?php endif; ?>
  <form method="post" action="<?= url('/order-delete.php') ?>" data-confirm="Delete this order permanently?" class="inline">
    <?= Csrf::field() ?>
    <input type="hidden" name="id" value="<?= $oid ?>">
    <button class="button-danger">Delete order</button>
  </form>
</div>
<form method="post" action="<?= url('/order-address.php') ?>" class="stack narrow">
  <?= Csrf::field() ?>
  <input type="hidden" name="id" value="<?= $oid ?>">
  <label>Delivery address
    <textarea name="delivery_address" rows="2" required minlength="10" maxlength="255"><?= View::e($order['delivery_address']) ?></textarea>
  </label>
  <button class="button-ghost">Save address</button>
</form>
<?php elseif ($pending): ?>
<form method="post" action="<?= url('/order-cancel.php') ?>" data-confirm="Cancel this order?" class="inline">
  <?= Csrf::field() ?>
  <input type="hidden" name="id" value="<?= $oid ?>">
  <button class="button-danger">Cancel order</button>
</form>
<?php endif; ?>
<p><a class="button-ghost" href="<?= url('/orders.php') ?>">← Back to orders</a></p>
