<?php ob_start(); ?>
<div class="card">
    <h2><?= htmlspecialchars($user['company_name']) ?> dashboard</h2>
    <p class="muted">Industry: <?= htmlspecialchars($user['industry_type']) ?> · Role: <?= htmlspecialchars($user['role']) ?> · Staff users: <?= (int)$staffCount ?></p>
    <p>
      <?php if (in_array($user['role'], ['owner','admin','editor'], true)): ?><a class="btn" href="/forms/create">Create feedback form</a><?php endif; ?>
      <?php if (in_array($user['role'], ['owner','admin'], true)): ?><a class="btn secondary" href="/staff">Manage staff</a><?php endif; ?>
    </p>
</div>

<div class="grid">
    <div class="card"><div class="small muted">Total responses</div><div class="metric"><?= (int)($stats['total_responses'] ?? 0) ?></div></div>
    <div class="card"><div class="small muted">Average rating</div><div class="metric"><?= htmlspecialchars((string)($stats['avg_rating'] ?? '0')) ?></div></div>
    <div class="card"><div class="small muted">Happy</div><div class="metric"><?= (int)($stats['happy_count'] ?? 0) ?></div></div>
    <div class="card"><div class="small muted">Unhappy</div><div class="metric"><?= (int)($stats['unhappy_count'] ?? 0) ?></div></div>
</div>

<div class="grid">
    <div class="card">
        <h3>Response trend</h3>
        <div class="chart-wrap"><canvas id="responsesChart"></canvas></div>
    </div>
    <div class="card">
        <h3>Sentiment mix</h3>
        <div class="chart-wrap"><canvas id="sentimentChart"></canvas></div>
    </div>
</div>

<div class="card">
    <h3>Your forms</h3>
    <?php if (empty($forms)): ?>
        <p class="muted">No forms yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Title</th><th>Industry</th><th>Audience</th><th>Score type</th><th>Public URL</th></tr></thead>
            <tbody>
            <?php foreach ($forms as $form): ?>
                <tr>
                    <td><?= htmlspecialchars($form['title']) ?></td>
                    <td><?= htmlspecialchars($form['industry_type']) ?></td>
                    <td><?= htmlspecialchars($form['audience_type']) ?></td>
                    <td><?= htmlspecialchars($form['score_type']) ?></td>
                    <td><a href="/f/<?= htmlspecialchars($form['slug']) ?>" target="_blank"><code class="inline">/f/<?= htmlspecialchars($form['slug']) ?></code></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="grid">
    <div class="card">
        <h3>Queue</h3>
        <p class="small muted">Run <code class="inline">php bin/process_queue.php</code> via cron or Docker worker to process background jobs. Unhappy feedback submissions enqueue an alert job automatically.</p>
        <form method="post" action="/queue/test">
          <?= $app->renderCsrfField() ?>
          <button class="btn secondary" type="submit">Create test queue job</button>
        </form>
    </div>
    <div class="card">
        <h3>Webhook setup</h3>
        <p class="small muted">Use the tenant-specific secret below to sign payloads with HMAC-SHA256 and send the digest in the <code class="inline">X-Signature</code> header.</p>
        <p><strong>tenant_id:</strong> <?= (int)$tenant['id'] ?></p>
        <p><strong>webhook_secret:</strong> <code class="inline"><?= htmlspecialchars($tenant['webhook_secret'] ?? '') ?></code></p>
        <pre class="code">POST /api/webhooks/event?tenant_id=<?= (int)$tenant['id'] ?>&event_type=service_completed
X-Signature: hash_hmac('sha256', rawBody, webhook_secret)</pre>
    </div>
</div>

<div class="card">
    <h3>Recent audit logs</h3>
    <?php if (empty($auditLogs)): ?>
        <p class="muted">No audit entries yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>When</th><th>Action</th><th>Entity</th><th>IP</th></tr></thead>
            <tbody>
            <?php foreach ($auditLogs as $row): ?>
                <tr><td><?= htmlspecialchars($row['created_at']) ?></td><td><?= htmlspecialchars($row['action']) ?></td><td><?= htmlspecialchars($row['entity_type']) ?></td><td><?= htmlspecialchars($row['ip_address']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
</script>
<?php
$trendLabels = array_map(fn($row) => $row['day'], $trend);
$trendCounts = array_map(fn($row) => (int)$row['responses'], $trend);
$sentimentData = [(int)($stats['happy_count'] ?? 0), (int)($stats['neutral_count'] ?? 0), (int)($stats['unhappy_count'] ?? 0)];
?>
<script>
const trendLabels = <?= json_encode($trendLabels) ?>;
const trendCounts = <?= json_encode($trendCounts) ?>;
const sentimentData = <?= json_encode($sentimentData) ?>;
new Chart(document.getElementById('responsesChart'), {type:'line',data:{labels:trendLabels,datasets:[{label:'Responses',data:trendCounts,borderColor:'#2563eb',tension:0.2}]},options:{responsive:true,maintainAspectRatio:false}});
new Chart(document.getElementById('sentimentChart'), {type:'doughnut',data:{labels:['Happy','Neutral','Unhappy'],datasets:[{data:sentimentData,backgroundColor:['#22c55e','#94a3b8','#ef4444']}]},options:{responsive:true,maintainAspectRatio:false}});
</script>
<?php $content = ob_get_clean(); require __DIR__ . '/../layouts/base.php'; ?>
