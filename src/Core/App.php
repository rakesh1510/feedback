<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\AuditLog;
use App\Models\RateLimit;

class App {
    public function __construct(public array $config, public Database $db) {
        $uploadDir = $this->config['app']['upload_dir'] ?? null;
        if ($uploadDir && !is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }
    }

    public function view(string $view, array $data = []): void {
        extract($data);
        $app = $this;
        $appName = $this->config['app']['name'] ?? 'Feedback MVP';
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        require __DIR__ . '/../Views/' . $view . '.php';
    }

    public function redirect(string $path): never { header('Location: ' . $path); exit; }
    public function setFlash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
    public function user(): ?array { return $_SESSION['user'] ?? null; }

    public function requireAuth(): void {
        if (!$this->user()) {
            $this->setFlash('Please log in first.','error');
            $this->redirect('/login');
        }
    }

    public function requireRole(array $roles): void {
        $this->requireAuth();
        $user = $this->user();
        if (!$user || !in_array($user['role'] ?? 'owner', $roles, true)) {
            http_response_code(403);
            echo 'Forbidden';
            exit;
        }
    }

    public function ip(): string {
        return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    }

    public function rateLimit(string $routeKey): void {
        $limiter = new RateLimit($this->db);
        $window = (int)($this->config['security']['rate_limit_window_seconds'] ?? 60);
        $max = (int)($this->config['security']['rate_limit_max_requests'] ?? 120);
        if (!$limiter->allow($this->ip(), $routeKey, $window, $max)) {
            http_response_code(429);
            echo 'Too many requests. Please try again in a minute.';
            exit;
        }
    }

    public function logAudit(?int $tenantId, string $action, string $entityType, ?int $entityId = null, array $meta = []): void {
        (new AuditLog($this->db))->create($tenantId, $action, $entityType, $entityId, $this->ip(), $meta);
    }

    public function verifyWebhookSignature(string $payload, string $providedSignature, string $secret): bool {
        $expected = hash_hmac('sha256', $payload, $secret);
        return hash_equals($expected, $providedSignature);
    }

    public function csrfToken(): string {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['_csrf_token'];
    }

    public function verifyCsrf(): void {
        $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || $token === '' || !hash_equals((string)($_SESSION['_csrf_token'] ?? ''), $token)) {
            http_response_code(419);
            echo 'Invalid CSRF token.';
            exit;
        }
    }

    public function renderCsrfField(): string {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars($this->csrfToken(), ENT_QUOTES) . '">';
    }

    public function loginUser(array $sessionUser): void {
        session_regenerate_id(true);
        $_SESSION['user'] = $sessionUser;
        $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    public function logoutUser(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
        }
        session_destroy();
    }

    public function assertSessionIntegrity(): void {
        if (!empty($_SESSION['user']) && isset($_SESSION['user_agent']) && ($_SERVER['HTTP_USER_AGENT'] ?? '') !== $_SESSION['user_agent']) {
            $this->logoutUser();
            session_start();
            $this->setFlash('Your session was reset for security reasons.', 'error');
        }
    }

    public function scanUploadedFile(string $path): array {
        $enabled = (bool)($this->config['security']['clamav_enabled'] ?? false);
        if (!$enabled) return [true, 'scan skipped'];
        $binary = (string)($this->config['security']['clamav_binary'] ?? 'clamscan');
        $args = trim((string)($this->config['security']['clamav_extra_args'] ?? '--no-summary'));
        $cmd = escapeshellcmd($binary) . ' ' . $args . ' ' . escapeshellarg($path);
        @exec($cmd, $output, $code);
        $joined = implode("\n", $output);
        if ($code === 0) return [true, $joined ?: 'clean'];
        if ($code === 1) return [false, $joined ?: 'infected'];
        return [false, $joined ?: 'scan failed'];
    }
}
