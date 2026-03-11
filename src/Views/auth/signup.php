<?php ob_start(); ?>
<div class="card">
  <h2>Create company account</h2>
  <form method="post" action="/signup">
    <?= $app->renderCsrfField() ?>
    <label>Company name</label><input type="text" name="company_name" required>
    <label>Email</label><input type="email" name="email" required>
    <label>Password</label><input type="password" name="password" required>
    <p class="small muted">Use at least 10 characters with uppercase, lowercase, and a number.</p>
    <label>Industry type</label>
    <select name="industry_type">
      <option value="general">General business</option>
      <option value="university">University</option>
      <option value="shop">Shop / retail</option>
      <option value="electronics">Electronics company</option>
      <option value="auto">Auto industry / service center</option>
      <option value="clinic">Clinic</option>
    </select>
    <button class="btn" type="submit">Create account</button>
  </form>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
