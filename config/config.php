<?php
declare(strict_types=1);
function env_value(string $key, ?string $default = null): ?string {
    static $env = null;
    if ($env === null) {
        $env = [];
        $envFile = dirname(__DIR__) . '/.env';
        if (file_exists($envFile)) {
            foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
                [$k, $v] = explode('=', $line, 2);
                $env[trim($k)] = trim($v);
            }
        }
    }
    return $env[$key] ?? $_ENV[$key] ?? $default;
}
return [
    'app' => [
        'name' => env_value('APP_NAME', 'Feedback MVP Secure'),
        'env' => env_value('APP_ENV', 'local'),
        'debug' => env_value('APP_DEBUG', 'true') === 'true',
        'url' => env_value('APP_URL', 'http://localhost:8000'),
        'upload_dir' => env_value('UPLOAD_DIR', dirname(__DIR__) . '/public/uploads'),
    ],
    'db' => [
        'host' => env_value('DB_HOST', '127.0.0.1'),
        'port' => env_value('DB_PORT', '3306'),
        'database' => env_value('DB_DATABASE', 'feedback_mvp'),
        'username' => env_value('DB_USERNAME', 'feedback_user'),
        'password' => env_value('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'rate_limit_window_seconds' => (int) env_value('RATE_LIMIT_WINDOW_SECONDS', '60'),
        'rate_limit_max_requests' => (int) env_value('RATE_LIMIT_MAX_REQUESTS', '120'),
        'session_cookie_secure' => env_value('SESSION_COOKIE_SECURE', 'false') === 'true',
        'session_cookie_httponly' => true,
        'session_cookie_samesite' => env_value('SESSION_COOKIE_SAMESITE', 'Lax'),
        'password_min_length' => (int) env_value('PASSWORD_MIN_LENGTH', '10'),
        'clamav_enabled' => env_value('CLAMAV_ENABLED', 'false') === 'true',
        'clamav_binary' => env_value('CLAMAV_BINARY', 'clamscan'),
        'clamav_extra_args' => env_value('CLAMAV_EXTRA_ARGS', '--no-summary'),
    ],
    'queue' => [
        'batch_size' => (int) env_value('QUEUE_BATCH_SIZE', '20'),
    ],
];
