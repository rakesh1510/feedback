<?php ob_start(); ?>
<div class="card">
    <h2><?= htmlspecialchars($form['title']) ?></h2>
    <p><strong>Company:</strong> <?= htmlspecialchars($form['company_name']) ?></p>
    <p><strong>Industry:</strong> <?= htmlspecialchars($form['industry_type']) ?></p>
    <p><strong>Audience:</strong> <?= htmlspecialchars($form['audience_type']) ?></p>

    <form method="post" enctype="multipart/form-data" action="/f/<?= htmlspecialchars($form['slug']) ?>">
        <?= $app->renderCsrfField() ?>
        <label>Your name</label>
        <input type="text" name="respondent_name">

        <label>Your email</label>
        <input type="email" name="respondent_email">

        <?php if ($form['score_type'] === 'csat' || $form['score_type'] === 'both'): ?>
            <label>Rating (1 to 5)</label>
            <select name="rating">
                <option value="">Select rating</option>
                <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
            </select>
        <?php endif; ?>

        <?php if ($form['score_type'] === 'nps' || $form['score_type'] === 'both'): ?>
            <label>NPS (0 to 10)</label>
            <select name="nps_score">
                <option value="">Select score</option>
                <?php for ($i = 0; $i <= 10; $i++): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?>
            </select>
        <?php endif; ?>

        <?php if (!empty($questions)): ?>
            <div class="card" style="background:#f9fafb;">
                <strong>Additional questions</strong>
                <?php foreach ($questions as $i => $q): ?>
                    <label><?= htmlspecialchars($q) ?></label>
                    <input type="text" name="q_<?= (int)$i ?>" placeholder="Your answer">
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <label>Comment</label>
        <textarea name="comment" rows="5" placeholder="Tell us more"></textarea>

        <label>Attachment (optional: image, PDF, text file)</label>
        <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt">

        <button class="btn" type="submit">Submit feedback</button>
    </form>
</div>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
