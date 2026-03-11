<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\App;
use App\Models\Tenant;
use App\Models\WebhookEvent;

class ApiController {
    public function __construct(private App $app) {}

    public function webhookEvent(array $params = []): void {
        header('Content-Type: application/json');
        $tenantId = (int)($_GET['tenant_id'] ?? $_POST['tenant_id'] ?? 0);
        $eventType = trim((string)($_GET['event_type'] ?? $_POST['event_type'] ?? 'generic'));
        $payload = file_get_contents('php://input') ?: json_encode($_POST);
        $signature = $_SERVER['HTTP_X_SIGNATURE'] ?? '';
        if ($tenantId <= 0) {
            http_response_code(422);
            echo json_encode(['error' => 'tenant_id is required']);
            return;
        }

        $tenant = (new Tenant($this->app->db))->findById($tenantId);
        if (!$tenant) {
            http_response_code(404);
            echo json_encode(['error' => 'Tenant not found']);
            return;
        }

        $verified = $signature !== '' && $this->app->verifyWebhookSignature($payload, $signature, (string)$tenant['webhook_secret']);
        (new WebhookEvent($this->app->db))->create($tenantId, $eventType, $payload, $verified, $this->app->ip());
        $this->app->logAudit($tenantId, $verified ? 'webhook_verified' : 'webhook_rejected', 'webhook_event', null, ['event_type' => $eventType]);

        if (!$verified) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Invalid signature']);
            return;
        }

        echo json_encode(['ok' => true, 'message' => 'Webhook accepted']);
    }
}
