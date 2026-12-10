</main>
<footer class="site-footer">
  <p>FreshCart Online Grocery Store · Web Programming project · <?= date('Y') ?></p>
</footer>
<script src="<?= url('/assets/js/api.js') ?>"></script>
<script src="<?= url('/assets/js/app.js') ?>"></script>
<script src="<?= url('/assets/js/validation.js') ?>"></script>
<?php foreach (($scripts ?? []) as $s): ?><script src="<?= url('/assets/js/') ?><?= \App\Support\View::e($s) ?>"></script><?php endforeach; ?>
</body>
</html>
