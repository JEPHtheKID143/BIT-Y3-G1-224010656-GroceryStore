<?php use App\Support\{Csrf, Flash, View}; ?>
<p class="eyebrow">Welcome back</p>
<h1>Log in</h1>
<form method="post" action="<?= url('/process-login.php') ?>" class="stack narrow" data-validate>
  <?= Csrf::field() ?>
  <label>Username or email
    <input name="login" required autocomplete="username" value="<?= View::e(Flash::old('login')) ?>">
  </label>
  <label>Password
    <input name="password" type="password" required autocomplete="current-password">
  </label>
  <button class="button">Log in</button>
  <p class="form-message" aria-live="polite"></p>
</form>
<p>No account? <a href="<?= url('/register.php') ?>">Create one</a>.</p>
