<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
class FeedbackForm {
    public function __construct(private Database $db) {}
    public function create(int $tenantId, string $title, string $slug, string $industryType, string $audienceType, string $scoreType, ?string $customQuestions = null): int {
        $this->db->query('INSERT INTO feedback_forms (tenant_id, title, slug, industry_type, audience_type, score_type, custom_questions_json, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())',
            [$tenantId, $title, $slug, $industryType, $audienceType, $scoreType, $customQuestions]);
        return (int)$this->db->pdo()->lastInsertId();
    }
    public function byTenant(int $tenantId): array {
        return $this->db->query('SELECT * FROM feedback_forms WHERE tenant_id = ? ORDER BY id DESC', [$tenantId])->fetchAll();
    }
    public function findBySlug(string $slug): ?array {
        $row = $this->db->query('SELECT f.*, t.company_name, t.id as tenant_id FROM feedback_forms f JOIN tenants t ON t.id = f.tenant_id WHERE f.slug = ? AND f.is_active = 1', [$slug])->fetch();
        return $row ?: null;
    }
    public function findByTenantAndId(int $tenantId, int $id): ?array {
        $row = $this->db->query('SELECT * FROM feedback_forms WHERE id = ? AND tenant_id = ?', [$id, $tenantId])->fetch();
        return $row ?: null;
    }
    public function slugExists(string $slug): bool {
        return (bool)$this->db->query('SELECT id FROM feedback_forms WHERE slug = ?', [$slug])->fetch();
    }
}
