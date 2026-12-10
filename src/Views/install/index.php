<?php use App\Support\{Csrf, View}; ?>
<p class="eyebrow">Setup</p>
<h1>Install the database</h1>

<?php if ($status['products'] > 0 || $status['users'] > 0): ?>
  <p class="notice success">
    The shop is already installed: <strong><?= (int)$status['products'] ?></strong> products and
    <strong><?= (int)$status['users'] ?></strong> users in database <code><?= View::e($dbName) ?></code>.
  </p>
  <p><a class="button" href="<?= url('/products.php') ?>">Go to the shop</a>
     <a class="button-ghost" href="<?= url('/login.php') ?>">Log in</a></p>
  <p class="muted">The installer is locked while the shop contains data.</p>
<?php else: ?>
  <p class="lede">This creates the database <code><?= View::e($dbName) ?></code>, its 4 tables, and loads
     20 demo products, 3 demo users and 4 demo orders.</p>
  <ol>
    <li>MySQL must be <strong>started</strong> in the XAMPP Control Panel.</li>
    <li>Click the button below.</li>
  </ol>
  <form method="post" action="<?= url('/install-run.php') ?>">
    <?= Csrf::field() ?>
    <button class="button">Install database and demo products</button>
  </form>
<?php endif; ?>
