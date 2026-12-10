<?php use App\Support\{Csrf, Flash, View}; ?>
<p class="eyebrow">Create account</p>
<h1>Register</h1>
<form method="post" action="<?= url('/process-registration.php') ?>" class="stack narrow" data-validate>
  <?= Csrf::field() ?>
  <label>Username
    <input name="username" required pattern="[A-Za-z0-9_]{3,30}" title="3-30 letters, digits or underscores" autocomplete="username" value="<?= View::e(Flash::old('username')) ?>">
  </label>
  <label>Email
    <input name="email" type="email" required maxlength="120" autocomplete="email" value="<?= View::e(Flash::old('email')) ?>">
  </label>
  <label>Password <small class="muted">(8+ characters, letters and digits)</small>
    <input name="password" type="password" required minlength="8" autocomplete="new-password">
  </label>
  <label>Confirm password
    <input name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
  </label>
  <button class="button">Register</button>
  <p class="form-message" aria-live="polite"></p>
</form>
<p>Already registered? <a href="<?= url('/login.php') ?>">Log in</a>.</p>
