<?php ob_start(); ?>
<div class="card hero">
    <h1>Feedback SaaS MVP Pro</h1>
    <p>Collect customer, student, or staff feedback with industry-based forms, file attachments, live charts, webhook verification, and audit tracking.</p>
    <p><a class="btn" href="/signup">Create account</a> <a class="btn btn-secondary" href="/login">Login</a></p>
</div>
<div class="grid">
    <div class="card"><h3>Multi-industry</h3><p>Use one platform for shops, universities, auto businesses, electronics companies, and service teams.</p></div>
    <div class="card"><h3>Attachments</h3><p>Let people upload photos, screenshots, or PDFs along with their feedback.</p></div>
    <div class="card"><h3>Audit ready</h3><p>Track important activity with audit logs and receive verified webhooks from external systems.</p></div>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>