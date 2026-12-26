<?php
declare(strict_types=1);

$config = require __DIR__ . DIRECTORY_SEPARATOR . 'app.php';
$database = $config['database'];
date_default_timezone_set($config['timezone']);

if ($database['host'] === '' || $database['name'] === '' || $database['user'] === '') {
    throw new RuntimeException('DB_HOST, DB_NAME et DB_USER doivent être renseignés.');
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
    $database['host'],
    $database['port'],
    $database['name']
);

$connection = new PDO($dsn, $database['user'], $database['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$connection->exec("SET time_zone = '+01:00'");

return $connection;
