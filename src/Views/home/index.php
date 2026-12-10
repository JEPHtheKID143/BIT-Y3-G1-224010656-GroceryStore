<?php use App\Support\View; ?>
<section class="hero hero-photo">
  <p class="eyebrow">Online Grocery Store</p>
  <h1>Fresh groceries, delivered to your door.</h1>
  <p class="lede">Browse fruit, vegetables, dairy and pantry staples. Add to your cart, check out in a minute.</p>
  <a class="button" href="<?= url('/products.php') ?>">Start shopping</a>
</section>

<h2 class="section-title">Shop by category</h2>
<div class="chips">
  <?php foreach ($categories as $c): ?>
    <a class="chip" href="<?= url('/products.php') ?>?category=<?= urlencode($c) ?>"><?= View::emoji($c) ?> <?= View::e($c) ?></a>
  <?php endforeach; ?>
</div>

<h2 class="section-title">Newly stocked</h2>
<section class="card-grid">
  <?php foreach ($featured as $p): View::partial('partials/product-card', ['p' => $p]); endforeach; ?>
</section>
