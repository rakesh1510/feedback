<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;

class Tenant {
    public function __construct(private Database $db) {}
    public function create(string $companyName, string $email, string $password, string $industry): int {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $secret = bin2hex(random_bytes(16));
        $this->db->query('INSERT INTO tenants (company_name, email, password_hash, industry_type, webhook_secret, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$companyName, $email, $hash, $industry, $secret]);
        return (int)$this->db->pdo()->lastInsertId();
    }
    public function findByEmail(string $email): ?array {
        $row = $this->db->query('SELECT * FROM tenants WHERE email = ?', [$email])->fetch();
        return $row ?: null;
    }
    public function findById(int $id): ?array {
        $row = $this->db->query('SELECT * FROM tenants WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }
}
