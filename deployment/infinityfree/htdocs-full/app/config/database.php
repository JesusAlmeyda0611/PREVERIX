<?php
declare(strict_types=1);

$config = require dirname(__DIR__) . '/config.php';
$database = $config['database'] ?? null;

if (!is_array($database)) {
    throw new RuntimeException('La configuración local de la base de datos no es válida.');
}

foreach (['host', 'port', 'name', 'charset', 'username', 'password'] as $key) {
    if (!array_key_exists($key, $database) || !is_scalar($database[$key])) {
        throw new RuntimeException('Falta un parámetro de conexión en app/config.php.');
    }
}

if (trim((string) $database['username']) === '') {
    throw new RuntimeException(
        'Configura PREVERIX_DB_USER en el entorno local antes de consultar el expediente.'
    );
}

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    (string) $database['host'],
    (int) $database['port'],
    (string) $database['name'],
    (string) $database['charset']
);

return new PDO(
    $dsn,
    (string) $database['username'],
    (string) $database['password'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
