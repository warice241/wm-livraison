<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');

set_exception_handler(static function (Throwable $exception): void {
    error_log(sprintf(
        '[WM Livraison API] %s in %s:%d',
        $exception->getMessage(),
        $exception->getFile(),
        $exception->getLine()
    ));

    http_response_code(500);
    echo json_encode([
        'error' => 'server_error',
        'message' => 'Une erreur interne est survenue.',
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
});

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('wm_livraison_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'middleware' . DIRECTORY_SEPARATOR . 'http.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'middleware' . DIRECTORY_SEPARATOR . 'auth.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'User.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'Commande.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR . 'AuthController.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'controllers' . DIRECTORY_SEPARATOR . 'CommandeController.php';
require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if (
    !is_string($requestPath)
    || preg_match('~(?:^|/)(api(?:/.*)?)$~D', $requestPath, $matches) !== 1
) {
    send_json(['error' => 'not_found', 'message' => 'Cette route API est introuvable.'], 404);
}

$path = '/' . $matches[1];
$path = rtrim($path, '/') ?: '/';
$database = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'database.php';

dispatch_api($database, $_SERVER['REQUEST_METHOD'] ?? 'GET', $path);
