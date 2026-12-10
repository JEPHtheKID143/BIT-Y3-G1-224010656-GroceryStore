<?php use App\Models\User; use App\Support\{Csrf, Flash, View}; $u = $user; ?>
<p class="eyebrow">Admin</p>
<h1><?= View::e($title) ?></h1>
<form method="post" action="<?= url('/user-save.php') ?>" class="stack narrow" data-validate>
  <?= Csrf::field() ?>
  <?php if ($u): ?><input type="hidden" name="id" value="<?= (int)$u['user_id'] ?>"><?php endif; ?>
  <label>Username
    <input name="username" required pattern="[A-Za-z0-9_]{3,30}" title="3-30 letters, digits or underscores" value="<?= View::e(Flash::old('username', $u['username'] ?? '')) ?>">
  </label>
  <label>Email
    <input name="email" type="email" required maxlength="120" value="<?= View::e(Flash::old('email', $u['email'] ?? '')) ?>">
  </label>
  <label>Role
    <?php $cur = Flash::old('role', $u['role'] ?? 'customer'); ?>
    <select name="role"><?php foreach (User::ROLES as $r): ?><option <?= $cur === $r ? 'selected' : '' ?>><?= $r ?></option><?php endforeach; ?></select>
  </label>
  <label>Password <?= $u ? '(leave blank to keep the current one)' : '' ?>
    <input name="password" type="password" minlength="8" autocomplete="new-password" <?= $u ? '' : 'required' ?>>
  </label>
  <div class="form-actions">
    <a href="<?= url('/users.php') ?>" class="button-ghost">Cancel</a>
    <button class="button">Save</button>
  </div>
  <p class="form-message" aria-live="polite"></p>
</form>
