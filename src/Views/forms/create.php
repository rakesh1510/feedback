<?php ob_start(); ?>
<div class="card">
  <h2>Create feedback form</h2>
  <form method="post" action="/forms/create">
    <?= $app->renderCsrfField() ?>
    <label>Title</label><input type="text" name="title" placeholder="Service feedback form" required>
    <label>Industry type</label>
    <select name="industry_type">
      <option value="general">General business</option>
      <option value="university">University</option>
      <option value="shop">Shop / retail</option>
      <option value="electronics">Electronics company</option>
      <option value="auto">Auto industry / service center</option>
      <option value="clinic">Clinic</option>
    </select>
    <label>Audience type</label>
    <select name="audience_type">
      <option value="customer">Customer</option>
      <option value="student">Student / user</option>
      <option value="staff">Internal staff</option>
    </select>
    <label>Score type</label>
    <select name="score_type">
      <option value="csat">CSAT / star rating</option>
      <option value="nps">NPS</option>
      <option value="both">Both</option>
    </select>
    <label>Custom questions (one per line)</label>
    <textarea name="custom_questions" rows="6" placeholder="What did we do well?&#10;What should we improve?&#10;Would you use our service again?"></textarea>
    <button class="btn" type="submit">Create form</button>
  </form>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
