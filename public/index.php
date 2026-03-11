<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
session_name('feedback_mvp');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool)$config['security']['session_cookie_secure'],
    'httponly' => (bool)$config['security']['session_cookie_httponly'],
    'samesite' => (string)$config['security']['session_cookie_samesite'],
]);
ini_set('session.use_strict_mode', '1');
session_start();

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) require $file;
});

use App\Core\App;
use App\Core\Database;
use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\FormController;
use App\Controllers\ApiController;
use App\Controllers\StaffController;
use App\Controllers\QueueController;

$db = new Database($config['db']);
$app = new App($config, $db);
$app->assertSessionIntegrity();
$router = new Router($app);

$router->get('/', [DashboardController::class, 'home']);
$router->get('/signup', [AuthController::class, 'showSignup']);
$router->post('/signup', [AuthController::class, 'signup']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/forms/create', [FormController::class, 'showCreate']);
$router->post('/forms/create', [FormController::class, 'create']);
$router->get('/f/{slug}', [FormController::class, 'publicForm']);
$router->post('/f/{slug}', [FormController::class, 'submitResponse']);
$router->get('/thanks', [FormController::class, 'thanks']);
$router->get('/staff', [StaffController::class, 'index']);
$router->post('/staff/create', [StaffController::class, 'create']);
$router->post('/staff/update', [StaffController::class, 'update']);
$router->post('/staff/delete', [StaffController::class, 'delete']);
$router->post('/queue/test', [QueueController::class, 'enqueueTest']);
$router->post('/api/webhooks/event', [ApiController::class, 'webhookEvent']);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
