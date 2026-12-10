<?php use App\Models\Product; use App\Support\{Csrf, Flash, View}; $p = $product; $scripts = ['product-image-preview.js']; ?>
<p class="eyebrow"><?= $p ? 'Edit' : 'Create' ?></p>
<h1><?= View::e($title) ?></h1>
<form method="post" enctype="multipart/form-data" action="<?= url('/product-save.php') ?>" class="stack narrow" data-validate>
  <?= Csrf::field() ?>
  <?php if ($p): ?><input type="hidden" name="id" value="<?= (int)$p['product_id'] ?>"><?php endif; ?>
  <label>Name
    <input name="name" required minlength="2" maxlength="120" value="<?= View::e(Flash::old('name', $p['name'] ?? '')) ?>">
  </label>
  <label>Category
    <input name="category" required minlength="2" maxlength="60" list="cat-list" value="<?= View::e(Flash::old('category', $p['category'] ?? '')) ?>">
    <datalist id="cat-list">
      <?php foreach (Product::categories() as $c): ?><option value="<?= View::e($c) ?>"><?php endforeach; ?>
    </datalist>
  </label>
  <label>Price (RWF)
    <input name="price" type="number" step="0.01" min="0.01" required value="<?= View::e(Flash::old('price', isset($p['price']) ? (string)(float)$p['price'] : '')) ?>">
  </label>
  <label>Stock
    <input name="stock" type="number" step="1" min="0" required value="<?= View::e(Flash::old('stock', (string)($p['stock'] ?? '0'))) ?>">
  </label>
  <label>Unit
    <?php $cur = Flash::old('unit', $p['unit'] ?? 'kg'); ?>
    <select name="unit">
      <?php foreach (Product::UNITS as $u): ?><option <?= $cur === $u ? 'selected' : '' ?>><?= View::e($u) ?></option><?php endforeach; ?>
    </select>
  </label>
  <label>Product image (JPG, PNG or WEBP · max 3 MB)
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="product-image">
  </label>
  <?php if (!empty($p['image_path'])): ?>
    <img class="form-image-preview" id="product-image-preview" src="<?= View::e(product_image($p)) ?>" alt="Current product image">
  <?php else: ?>
    <img class="form-image-preview" id="product-image-preview" alt="Selected product image preview" hidden>
  <?php endif; ?>
  <div class="form-actions">
    <a href="<?= url('/products.php') ?>" class="button-ghost">Cancel</a>
    <button class="button">Save</button>
  </div>
  <p class="form-message" aria-live="polite"></p>
</form>
