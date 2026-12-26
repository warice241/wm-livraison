<?php
declare(strict_types=1);

$envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

if (is_file($envFile)) {
    $localEnvironment = parse_ini_file($envFile, false, INI_SCANNER_RAW);

    if ($localEnvironment === false) {
        throw new RuntimeException('Impossible de lire le fichier .env.');
    }

    foreach ($localEnvironment as $name => $value) {
        if (getenv((string) $name) === false) {
            putenv($name . '=' . $value);
        }
    }
}

$readEnvironment = static function (string $name, string $default): string {
    $value = getenv($name);

    return $value === false ? $default : $value;
};

$debugValue = filter_var(
    $readEnvironment('APP_DEBUG', 'false'),
    FILTER_VALIDATE_BOOLEAN,
    FILTER_NULL_ON_FAILURE
);

if ($debugValue === null) {
    throw new RuntimeException('La valeur APP_DEBUG doit être true ou false.');
}

$databasePort = filter_var(
    $readEnvironment('DB_PORT', '3306'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 65535]]
);

if ($databasePort === false) {
    throw new RuntimeException('DB_PORT doit être un port valide.');
}

return [
    'environment' => $readEnvironment('APP_ENV', 'development'),
    'debug' => $debugValue,
    'timezone' => 'Africa/Libreville',
    'database' => [
        'host' => $readEnvironment('DB_HOST', '127.0.0.1'),
        'port' => $databasePort,
        'name' => $readEnvironment('DB_NAME', 'wm_livraison'),
        'user' => $readEnvironment('DB_USER', 'root'),
        'password' => $readEnvironment('DB_PASSWORD', ''),
    ],
];
