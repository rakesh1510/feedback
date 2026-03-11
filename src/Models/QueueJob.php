<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;

class QueueJob {
    public function __construct(private Database $db) {}

    public function create(int $tenantId, string $type, array $payload): int {
        $this->db->query('INSERT INTO queue_jobs (tenant_id, job_type, payload_json, status, available_at, attempts, created_at, updated_at) VALUES (?, ?, ?, "pending", NOW(), 0, NOW(), NOW())',
            [$tenantId, $type, json_encode($payload, JSON_UNESCAPED_UNICODE)]);
        return (int)$this->db->pdo()->lastInsertId();
    }

    public function reserveBatch(int $limit = 20): array {
        $this->db->query("UPDATE queue_jobs SET status='processing', attempts = attempts + 1, updated_at = NOW() WHERE id IN (
            SELECT id FROM (
                SELECT id FROM queue_jobs WHERE status='pending' AND available_at <= NOW() ORDER BY id ASC LIMIT " . (int)$limit . "
            ) q
        )");
        return $this->db->query("SELECT * FROM queue_jobs WHERE status='processing' ORDER BY id ASC LIMIT " . (int)$limit)->fetchAll();
    }

    public function markDone(int $id): void {
        $this->db->query("UPDATE queue_jobs SET status='done', updated_at=NOW() WHERE id=?", [$id]);
    }

    public function markFailed(int $id, string $message): void {
        $this->db->query("UPDATE queue_jobs SET status='failed', error_message=?, updated_at=NOW() WHERE id=?", [$message, $id]);
    }
}
