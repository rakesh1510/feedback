<?php ob_start(); ?>
<div class="card">
    <h2>Thank you</h2>
    <p>Your feedback was submitted successfully.</p>
    <p><a class="btn btn-secondary" href="/">Back to home</a></p>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>