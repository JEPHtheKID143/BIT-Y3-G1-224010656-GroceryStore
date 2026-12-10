<?php use App\Models\Order; use App\Support\{Auth, View}; ?>
<p class="eyebrow">Orders</p>
<h1><?= View::e($title) ?></h1>
<form method="get" action="<?= url('/orders.php') ?>" class="toolbar">
  <select name="status" aria-label="Filter by status">
    <option value="">All statuses</option>
    <?php foreach (Order::STATUSES as $s): ?><option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
  </select>
  <button class="button">Filter</button>
  <p class="count"><strong><?= count($orders) ?></strong> order(s)</p>
</form>
<?php if (!$orders): ?>
  <p>No orders yet. <a href="<?= url('/products.php') ?>">Start shopping</a>.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>#</th><?php if (Auth::isAdmin()): ?><th>Customer</th><?php endif; ?><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td><?= (int)$o['order_id'] ?></td>
      <?php if (Auth::isAdmin()): ?><td><?= View::e($o['username']) ?></td><?php endif; ?>
      <td><?= View::e(substr((string)$o['order_date'], 0, 16)) ?></td>
      <td><?= View::e(View::money($o['total'])) ?></td>
      <td><span class="status s-<?= View::e(strtolower($o['status'])) ?>"><?= View::e($o['status']) ?></span></td>
      <td><a class="button-ghost" href="<?= url('/order-show.php') ?>?id=<?= (int)$o['order_id'] ?>">View</a>
        <a class="button-ghost" href="<?= url('/order-receipt.php') ?>?id=<?= (int)$o['order_id'] ?>&amp;type=receipt">Receipt PDF</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
