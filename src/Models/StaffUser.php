<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;

class StaffUser {
    public function __construct(private Database $db) {}

    public function create(int $tenantId, string $name, string $email, string $password, string $role): int {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $this->db->query('INSERT INTO staff_users (tenant_id, full_name, email, password_hash, role, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, NOW())',
            [$tenantId, $name, $email, $hash, $role]);
        return (int)$this->db->pdo()->lastInsertId();
    }

    public function findByEmail(string $email): ?array {
        $row = $this->db->query('SELECT su.*, t.company_name, t.industry_type FROM staff_users su JOIN tenants t ON t.id = su.tenant_id WHERE su.email = ? AND su.is_active = 1', [$email])->fetch();
        return $row ?: null;
    }

    public function byTenant(int $tenantId): array {
        return $this->db->query('SELECT * FROM staff_users WHERE tenant_id = ? ORDER BY id DESC', [$tenantId])->fetchAll();
    }

    public function findByTenantAndId(int $tenantId, int $id): ?array {
        $row = $this->db->query('SELECT * FROM staff_users WHERE tenant_id = ? AND id = ?', [$tenantId, $id])->fetch();
        return $row ?: null;
    }

    public function update(int $tenantId, int $id, string $name, string $email, string $role, bool $active): void {
        $this->db->query('UPDATE staff_users SET full_name=?, email=?, role=?, is_active=? WHERE tenant_id=? AND id=?',
            [$name, $email, $role, $active ? 1 : 0, $tenantId, $id]);
    }

    public function delete(int $tenantId, int $id): void {
        $this->db->query('DELETE FROM staff_users WHERE tenant_id = ? AND id = ?', [$tenantId, $id]);
    }

    public function emailExistsForTenant(int $tenantId, string $email, ?int $ignoreId = null): bool {
        $sql = 'SELECT id FROM staff_users WHERE tenant_id=? AND email=?';
        $params = [$tenantId, $email];
        if ($ignoreId) { $sql .= ' AND id != ?'; $params[] = $ignoreId; }
        return (bool)$this->db->query($sql, $params)->fetch();
    }
}
