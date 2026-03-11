<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
class AuditLog {
    public function __construct(private Database $db) {}
    public function create(?int $tenantId, string $action, string $entityType, ?int $entityId, string $ipAddress, array $meta = []): void {
        $this->db->query('INSERT INTO audit_logs (tenant_id, action, entity_type, entity_id, ip_address, meta_json, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$tenantId, $action, $entityType, $entityId, $ipAddress, json_encode($meta, JSON_UNESCAPED_UNICODE)]);
    }
    public function recentByTenant(int $tenantId, int $limit = 20): array {
        return $this->db->query('SELECT * FROM audit_logs WHERE tenant_id = ? ORDER BY id DESC LIMIT ' . (int)$limit, [$tenantId])->fetchAll();
    }
}
