<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
class WebhookEvent {
    public function __construct(private Database $db) {}
    public function create(int $tenantId, string $eventType, string $payload, bool $verified, string $ipAddress): int {
        $this->db->query('INSERT INTO webhook_events (tenant_id, event_type, payload_json, verified, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$tenantId, $eventType, $payload, $verified ? 1 : 0, $ipAddress]);
        return (int)$this->db->pdo()->lastInsertId();
    }
}
