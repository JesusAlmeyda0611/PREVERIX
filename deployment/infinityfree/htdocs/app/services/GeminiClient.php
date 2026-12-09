<?php
declare(strict_types=1);

final class GeminiClient
{
    private const API_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models/';
    private const CONNECT_TIMEOUT_SECONDS = 10;
    private const REQUEST_TIMEOUT_SECONDS = 45;

    private string $apiKey;
    private string $model;
    private int $lastHttpStatus = 0;

    public function __construct(?string $apiKey = null, ?string $model = null)
    {
        $apiKey = $apiKey ?? getenv('GEMINI_API_KEY');
        $model = $model ?? getenv('GEMINI_MODEL');

        if (!is_string($apiKey) || trim($apiKey) === '' || self::isPlaceholder($apiKey)) {
            throw new RuntimeException('Configura GEMINI_API_KEY en el archivo .env local.');
        }

        if (!is_string($model) || trim($model) === '' || self::isPlaceholder($model)) {
            throw new RuntimeException('Configura un modelo Gemini válido en GEMINI_MODEL.');
        }

        $model = trim($model);
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/', $model) !== 1) {
            throw new RuntimeException('El valor configurado en GEMINI_MODEL no tiene un formato válido.');
        }

        $this->apiKey = trim($apiKey);
        $this->model = $model;
    }

    public function generateJson(string $prompt, array $responseSchema): mixed
    {
        if (trim($prompt) === '') {
            throw new InvalidArgumentException('El prompt no puede estar vacío.');
        }
        self::validateSchema($responseSchema);

        if (!function_exists('curl_init')) {
            throw new RuntimeException('La extensión cURL de PHP es necesaria para conectar con Gemini.');
        }

        try {
            $requestBody = json_encode(
                [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $prompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'responseJsonSchema' => $responseSchema,
                    ],
                ],
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new InvalidArgumentException('No se pudo preparar la solicitud JSON para Gemini.');
        }

        $handle = curl_init(self::API_BASE_URL . rawurlencode($this->model) . ':generateContent');
        if ($handle === false) {
            throw new RuntimeException('No se pudo inicializar la conexión segura con Gemini.');
        }

        $optionsSet = curl_setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $requestBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey,
            ],
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT_SECONDS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if (!$optionsSet) {
            curl_close($handle);
            throw new RuntimeException('No se pudo preparar la solicitud segura para Gemini.');
        }

        $responseBody = curl_exec($handle);
        $curlErrorNumber = curl_errno($handle);
        $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);
        $this->lastHttpStatus = $httpStatus;

        if ($responseBody === false) {
            if ($curlErrorNumber === CURLE_OPERATION_TIMEDOUT) {
                throw new RuntimeException('La solicitud a Gemini excedió el tiempo de espera.');
            }
            throw new RuntimeException('No se pudo completar la conexión con Gemini.');
        }

        if ($httpStatus < 200 || $httpStatus >= 300) {
            throw new RuntimeException(self::httpErrorMessage($httpStatus, (string) $responseBody, $this->apiKey));
        }

        try {
            $response = json_decode($responseBody, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Gemini devolvió una respuesta que no es JSON válido.');
        }

        $text = self::extractCandidateText($response);
        try {
            $result = json_decode($text, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Gemini no devolvió contenido JSON válido.');
        }

        self::validateValue($result, $responseSchema);

        return $result;
    }

    public function getLastHttpStatus(): int
    {
        return $this->lastHttpStatus;
    }

    private static function isPlaceholder(string $value): bool
    {
        $normalized = strtolower(trim($value));

        foreach (['replace_with', 'your_api_key', 'your_model', 'placeholder', 'changeme'] as $marker) {
            if (strpos($normalized, $marker) !== false) {
                return true;
            }
        }

        return $normalized[0] === '<' || $normalized[0] === '[';
    }

    private static function httpErrorMessage(int $status, string $responseBody, string $apiKey): string
    {
        $error = json_decode($responseBody);
        $errorStatus = null;
        $errorMessage = null;

        if ($error instanceof stdClass && isset($error->error) && $error->error instanceof stdClass) {
            if (isset($error->error->status) && is_string($error->error->status)) {
                $candidateStatus = $error->error->status;
                if (preg_match('/^[A-Z][A-Z0-9_]{0,63}$/', $candidateStatus) === 1) {
                    $errorStatus = $candidateStatus;
                }
            }

            if (isset($error->error->message) && is_string($error->error->message)) {
                $errorMessage = $error->error->message;
            }
        }

        if ($errorMessage !== null) {
            $encodedApiKey = rawurlencode($apiKey);
            $errorMessage = str_replace(
                array_filter([$apiKey, $encodedApiKey, urlencode($apiKey)]),
                '[REDACTED]',
                $errorMessage
            );
            $errorMessage = preg_replace(
                '/\bAIza[0-9A-Za-z_-]{20,}\b/',
                '[REDACTED]',
                $errorMessage
            );
            $errorMessage = preg_replace(
                '/\bBearer\s+[A-Za-z0-9._~+\/=-]+/i',
                'Bearer [REDACTED]',
                $errorMessage
            );
            $errorMessage = preg_replace('/[\x00-\x1F\x7F]+/', ' ', $errorMessage);
            $errorMessage = trim(substr($errorMessage, 0, 500));
        }

        $diagnostic = 'Gemini API devolvió HTTP ' . $status;
        if ($errorStatus !== null) {
            $diagnostic .= ' (' . $errorStatus . ')';
        }
        if ($errorMessage !== null && $errorMessage !== '') {
            return $diagnostic . ': ' . $errorMessage;
        }

        return $diagnostic . ' sin un detalle de error JSON legible.';
    }

    private static function extractCandidateText(mixed $response): string
    {
        if (
            !$response instanceof stdClass
            || !isset($response->candidates[0]->content->parts)
            || !is_array($response->candidates[0]->content->parts)
        ) {
            throw new UnexpectedValueException('Gemini no devolvió un candidato con contenido JSON.');
        }

        $text = '';
        foreach ($response->candidates[0]->content->parts as $part) {
            if ($part instanceof stdClass && isset($part->text) && is_string($part->text)) {
                $text .= $part->text;
            }
        }

        if ($text === '') {
            throw new UnexpectedValueException('Gemini devolvió una respuesta sin contenido JSON.');
        }

        return $text;
    }

    private static function validateSchema(array $schema): void
    {
        $supportedTypes = ['object', 'array', 'string', 'number', 'integer', 'boolean', 'null'];
        if (!isset($schema['type']) || !in_array($schema['type'], $supportedTypes, true)) {
            throw new InvalidArgumentException('El esquema solicitado contiene un tipo no compatible.');
        }

        if ($schema['type'] === 'object') {
            $properties = $schema['properties'] ?? [];
            if (!is_array($properties)) {
                throw new InvalidArgumentException('Las propiedades del esquema JSON no son válidas.');
            }
            foreach ($properties as $propertySchema) {
                if (!is_array($propertySchema)) {
                    throw new InvalidArgumentException('Una propiedad del esquema JSON no es válida.');
                }
                self::validateSchema($propertySchema);
            }
        }

        if ($schema['type'] === 'array') {
            if (!isset($schema['items']) || !is_array($schema['items'])) {
                throw new InvalidArgumentException('El esquema de una lista debe definir sus elementos.');
            }
            self::validateSchema($schema['items']);
        }
    }

    private static function validateValue(mixed $value, array $schema, string $path = 'response'): void
    {
        if ($value === null && ($schema['nullable'] ?? false) === true) {
            return;
        }

        $type = $schema['type'];
        $validType = match ($type) {
            'object' => $value instanceof stdClass,
            'array' => is_array($value),
            'string' => is_string($value),
            'number' => is_int($value) || is_float($value),
            'integer' => is_int($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            default => false,
        };

        if (!$validType) {
            throw new UnexpectedValueException('La respuesta JSON no coincide con el esquema solicitado.');
        }

        if ($type === 'object') {
            $properties = $schema['properties'] ?? [];
            foreach ($schema['required'] ?? [] as $requiredName) {
                if (!property_exists($value, $requiredName)) {
                    throw new UnexpectedValueException('La respuesta JSON no coincide con el esquema solicitado.');
                }
            }

            foreach ($properties as $name => $propertySchema) {
                if (property_exists($value, (string) $name)) {
                    self::validateValue($value->{$name}, $propertySchema, $path . '.' . $name);
                }
            }
        }

        if ($type === 'array') {
            foreach ($value as $index => $item) {
                self::validateValue($item, $schema['items'], $path . '[' . $index . ']');
            }
        }

        if (isset($schema['enum']) && !in_array($value, $schema['enum'], true)) {
            throw new UnexpectedValueException('La respuesta JSON no coincide con el esquema solicitado.');
        }
    }
}
