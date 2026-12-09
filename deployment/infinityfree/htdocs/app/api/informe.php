<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
        | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_THROW_ON_ERROR
    );
    exit;
};

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    $respond(405, [
        'ok' => false,
        'error' => 'Método no permitido. Utiliza POST.',
    ]);
}

$rawBody = file_get_contents('php://input');

try {
    $data = json_decode(
        $rawBody === false ? '' : $rawBody,
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException) {
    $respond(400, [
        'ok' => false,
        'error' => 'El cuerpo de la solicitud no contiene JSON válido.',
    ]);
}

if (!is_array($data)) {
    $respond(400, [
        'ok' => false,
        'error' => 'Se esperaba un objeto JSON.',
    ]);
}

$rawId = $data['expediente_id'] ?? null;

if (
    !(is_int($rawId) || (is_string($rawId) && ctype_digit($rawId)))
    || filter_var($rawId, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1],
    ]) === false
) {
    $respond(400, [
        'ok' => false,
        'error' => 'expediente_id debe ser un entero positivo.',
    ]);
}

$expedienteId = (int) $rawId;
$texto = $data['texto'] ?? null;

if (!is_string($texto)) {
    $respond(400, [
        'ok' => false,
        'error' => 'El campo texto es obligatorio.',
    ]);
}

$texto = trim($texto);
$characterCount = preg_match_all('/./us', $texto);

if (
    $texto === ''
    || $characterCount === false
    || $characterCount > 1000
) {
    $respond(400, [
        'ok' => false,
        'error' => 'El resumen debe contener entre 1 y 1000 caracteres.',
    ]);
}

try {
    $pdo = require dirname(__DIR__) . '/config/database.php';

    $check = $pdo->prepare(
        'SELECT expediente_id
         FROM expedientes
         WHERE expediente_id = :expediente_id'
    );

    $check->execute([
        ':expediente_id' => $expedienteId,
    ]);

    if ($check->fetchColumn() === false) {
        $respond(404, [
            'ok' => false,
            'error' => 'El expediente solicitado no existe.',
        ]);
    }

    $insert = $pdo->prepare(
        'INSERT INTO informes_auditoria
            (expediente_id, texto_resumen)
         VALUES
            (:expediente_id, :texto_resumen)'
    );

    $insert->execute([
        ':expediente_id' => $expedienteId,
        ':texto_resumen' => $texto,
    ]);

    $informeId = (int) $pdo->lastInsertId();

    $respond(201, [
        'ok' => true,
        'mensaje' => 'Informe de auditoría guardado correctamente.',
        'informe_id' => $informeId,
        'expediente_id' => $expedienteId,
        'fecha_registro' => date('Y-m-d H:i:s'),
    ]);

} catch (PDOException $exception) {
    error_log(
        '[PREVERIX API informe] PDOException: '
        . $exception->getMessage()
    );

    $respond(500, [
        'ok' => false,
        'error' => 'No se pudo guardar el informe.',
    ]);

} catch (Throwable $exception) {
    error_log(
        '[PREVERIX API informe] Throwable: '
        . $exception->getMessage()
    );

    $respond(500, [
        'ok' => false,
        'error' => 'No se pudo completar la operación.',
    ]);
}
