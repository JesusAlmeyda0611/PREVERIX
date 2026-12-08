<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/env.php';
loadLocalEnvironment(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env');
require_once dirname(__DIR__) . '/services/GeminiClient.php';

$client = null;

try {
    $client = new GeminiClient();
    $result = $client->generateJson(
        'Devuelve un objeto JSON con connected igual a true y un mensaje breve indicando que esta solicitud de prueba recibió respuesta.',
        [
            'type' => 'object',
            'properties' => [
                'connected' => ['type' => 'boolean'],
                'message' => ['type' => 'string'],
            ],
            'required' => ['connected', 'message'],
        ]
    );

    if ($result->connected !== true || trim($result->message) === '') {
        throw new UnexpectedValueException('La respuesta real de Gemini no superó la comprobación de conexión.');
    }

    $httpStatus = $client->getLastHttpStatus();
    if ($httpStatus !== 200) {
        throw new UnexpectedValueException('Gemini respondió con HTTP ' . $httpStatus . '; se esperaba HTTP 200.');
    }

    echo "HTTP_STATUS=200\n";
    echo "Conexión con Gemini comprobada mediante una respuesta JSON válida.\n";
} catch (Throwable $exception) {
    if ($client instanceof GeminiClient && $client->getLastHttpStatus() > 0) {
        fwrite(STDERR, 'HTTP_STATUS=' . $client->getLastHttpStatus() . PHP_EOL);
    }
    fwrite(STDERR, 'Prueba de Gemini fallida: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
