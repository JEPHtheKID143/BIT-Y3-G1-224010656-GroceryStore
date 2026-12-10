<?php use App\Support\{Auth, Csrf, View}; ?>
<p class="eyebrow">Admin</p>
<h1>Users</h1>
<form method="get" action="<?= url('/users.php') ?>" class="toolbar">
  <input type="search" name="q" placeholder="Search username or email…" value="<?= View::e($q) ?>" aria-label="Search users">
  <button class="button">Search</button>
  <a class="button" href="<?= url('/user-form.php') ?>">+ New user</a>
  <p class="count"><strong><?= count($users) ?></strong> user(s)</p>
</form>
<div class="table-wrap">
<table class="table">
  <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Created</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><?= (int)$u['user_id'] ?></td>
      <td><?= View::e($u['username']) ?></td>
      <td><?= View::e($u['email']) ?></td>
      <td><span class="status <?= $u['role'] === 'admin' ? 's-processing' : 's-pending' ?>"><?= View::e($u['role']) ?></span></td>
      <td><?= View::e(substr((string)$u['created_at'], 0, 10)) ?></td>
      <td class="actions">
        <a class="button-ghost" href="<?= url('/user-form.php') ?>?id=<?= (int)$u['user_id'] ?>">Edit</a>
        <?php if ((int)$u['user_id'] !== Auth::id()): ?>
        <form method="post" action="<?= url('/user-delete.php') ?>" data-confirm="Delete this user?" class="inline">
          <?= Csrf::field() ?>
          <input type="hidden" name="id" value="<?= (int)$u['user_id'] ?>">
          <button class="button-danger">Delete</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
