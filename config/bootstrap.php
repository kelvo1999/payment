<?php
declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));
require_once ROOT_DIR . '/src/Env.php';
Env::load(ROOT_DIR . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'Africa/Nairobi'));

if (session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'httponly' => true, 'secure' => $secure, 'samesite' => 'Lax'
    ]);
    session_start();
}

require_once ROOT_DIR . '/src/Database.php';
require_once ROOT_DIR . '/src/Http.php';
require_once ROOT_DIR . '/src/PaymentRepository.php';
require_once ROOT_DIR . '/src/Daraja.php';
require_once ROOT_DIR . '/src/PayPal.php';

function app_config(string $key, ?string $default = null): ?string {
    return Env::get($key, $default);
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function require_csrf(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        Http::json(['error' => 'Invalid CSRF token'], 419);
    }
}
function json_input(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
