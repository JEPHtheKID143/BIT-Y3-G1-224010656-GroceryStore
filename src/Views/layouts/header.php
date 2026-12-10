<?php
use App\Services\CartService;
use App\Support\{Auth, Csrf, Flash, View};
$user = Auth::user();
$success = Flash::get('success');
$error   = Flash::get('error');
$errors  = Flash::get('errors', []);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= View::e(Csrf::token()) ?>">
<meta name="base-url" content="<?= View::e(\App\Support\Url::base()) ?>">
<title><?= View::e($title ?? 'Grocery Store') ?> · FreshCart</title>
<link rel="stylesheet" href="<?= url('/assets/css/style.css') ?>">
</head>
<body>
<header class="site-header">
  <a class="brand" href="<?= url('/') ?>">🛒 FreshCart</a>
  <nav aria-label="Primary">
    <a href="<?= url('/') ?>">Home</a>
    <a href="<?= url('/products.php') ?>">Products</a>
    <a href="<?= url('/cart.php') ?>">Cart <span id="cart-count" class="badge"><?= CartService::count() ?></span></a>
    <?php if ($user): ?>
      <a href="<?= url('/orders.php') ?>"><?= Auth::isAdmin() ? 'All orders' : 'My orders' ?></a>
      <?php if (Auth::isAdmin()): ?>
        <a href="<?= url('/dashboard.php') ?>">Dashboard</a>
        <a href="<?= url('/users.php') ?>">Users</a>
      <?php endif; ?>
      <span class="who"><?= View::e($user['username']) ?> (<?= View::e($user['role']) ?>)</span>
      <form method="post" action="<?= url('/logout.php') ?>" class="inline">
        <?= Csrf::field() ?>
        <button class="link-button">Log out</button>
      </form>
    <?php else: ?>
      <a href="<?= url('/login.php') ?>">Log in</a>
      <a href="<?= url('/register.php') ?>">Register</a>
    <?php endif; ?>
  </nav>
</header>
<main class="container">
<?php if ($success): ?><p class="notice success" role="status"><?= View::e($success) ?></p><?php endif; ?>
<?php if ($error): ?><p class="notice error" role="alert"><?= View::e($error) ?></p><?php endif; ?>
<?php if ($errors): ?>
  <ul class="notice error error-list" role="alert">
    <?php foreach ($errors as $msg): ?><li><?= View::e($msg) ?></li><?php endforeach; ?>
  </ul>
<?php endif; ?>
