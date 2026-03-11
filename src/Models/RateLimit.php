<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Database;
class RateLimit {
    public function __construct(private Database $db) {}
    public function allow(string $ipAddress, string $routeKey, int $windowSeconds, int $maxRequests): bool {
        $this->db->query('DELETE FROM rate_limits WHERE window_expires_at < NOW()');
        $row = $this->db->query('SELECT * FROM rate_limits WHERE ip_address = ? AND route_key = ?', [$ipAddress, $routeKey])->fetch();
        if (!$row) {
            $this->db->query('INSERT INTO rate_limits (ip_address, route_key, hit_count, window_expires_at, created_at) VALUES (?, ?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND), NOW())',
                [$ipAddress, $routeKey, $windowSeconds]);
            return true;
        }
        if ((int)$row['hit_count'] >= $maxRequests) {
            return false;
        }
        $this->db->query('UPDATE rate_limits SET hit_count = hit_count + 1 WHERE id = ?', [$row['id']]);
        return true;
    }
}
