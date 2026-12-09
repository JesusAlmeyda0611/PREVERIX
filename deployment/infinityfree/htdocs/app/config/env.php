<?php
declare(strict_types=1);

function loadLocalEnvironment(string $path, array $overrideKeys = []): void
{
    if (!is_file($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        throw new RuntimeException('No se pudo leer el archivo de configuración local.');
    }

    $loadedKeys = [];

    foreach ($lines as $line) {
        if (trim($line) === '' || preg_match('/^\s*#/', $line) === 1) {
            continue;
        }

        if (
            preg_match(
                '/^\s*(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*?)\s*$/',
                $line,
                $matches
            ) !== 1
        ) {
            throw new RuntimeException('El archivo de configuración local tiene un formato no válido.');
        }

        $name = $matches[1];
        $value = $matches[2];

        if (isset($loadedKeys[$name])) {
            throw new RuntimeException('El archivo de configuración local contiene una variable duplicada.');
        }
        $loadedKeys[$name] = true;

        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $quote = $value[0];
            if (strlen($value) < 2 || substr($value, -1) !== $quote) {
                throw new RuntimeException('El archivo de configuración local tiene un formato no válido.');
            }
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        if ($value === null) {
            throw new RuntimeException('El archivo de configuración local tiene un formato no válido.');
        }

        if (getenv($name) === false || in_array($name, $overrideKeys, true)) {
            putenv($name . '=' . $value);
        }
    }
}
