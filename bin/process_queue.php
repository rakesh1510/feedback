#!/usr/bin/env php
<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\App;
use App\Core\Database;
use App\Models\QueueJob;

$db = new Database($config['db']);
$app = new App($config, $db);
$model = new QueueJob($db);
$limit = (int)($config['queue']['batch_size'] ?? 20);
$jobs = $model->reserveBatch($limit);

if (empty($jobs)) {
    echo "No pending jobs\n";
    exit(0);
}

foreach ($jobs as $job) {
    try {
        $payload = json_decode((string)$job['payload_json'], true) ?: [];
        $line = '[' . date('c') . '] tenant=' . $job['tenant_id'] . ' type=' . $job['job_type'] . ' payload=' . json_encode($payload, JSON_UNESCAPED_UNICODE) . PHP_EOL;
        $logDir = __DIR__ . '/../storage/logs';
        if (!is_dir($logDir)) @mkdir($logDir, 0775, true);
        file_put_contents($logDir . '/queue_worker.log', $line, FILE_APPEND);
        $app->logAudit((int)$job['tenant_id'], 'queue_done', 'queue_job', (int)$job['id'], ['job_type' => $job['job_type']]);
        $model->markDone((int)$job['id']);
        echo "Processed job #" . $job['id'] . "\n";
    } catch (Throwable $e) {
        $model->markFailed((int)$job['id'], $e->getMessage());
        fwrite(STDERR, "Failed job #" . $job['id'] . ': ' . $e->getMessage() . "\n");
    }
}
