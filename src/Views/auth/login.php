<?php ob_start(); ?>
<div class="card">
  <h2>Login</h2>
  <form method="post" action="/login">
    <?= $app->renderCsrfField() ?>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><input type="password" name="password" required>
    <button class="btn" type="submit">Login</button>
  </form>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
