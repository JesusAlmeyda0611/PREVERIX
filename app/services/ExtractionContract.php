<?php
declare(strict_types=1);

final class ExtractionContract
{
    public static function jsonSchema(): array
    {
        $claimProperties = [
            'sujeto_tipo' => [
                'type' => 'string',
                'enum' => ['organizacion', 'cargo', 'persona'],
            ],
            'sujeto' => ['type' => 'string'],
            'atributo' => [
                'type' => 'string',
                'enum' => ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'],
            ],
            'valor' => ['type' => 'string'],
            'texto_literal' => ['type' => 'string'],
            'idioma' => ['type' => 'string', 'enum' => ['es', 'en']],
            'traduccion_es' => ['type' => 'string', 'nullable' => true],
            'es_inferencia' => ['type' => 'boolean'],
            'es_vacante' => ['type' => 'boolean'],
        ];

        return [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['afirmaciones', 'instrucciones_detectadas'],
            'properties' => [
                'afirmaciones' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => array_keys($claimProperties),
                        'properties' => $claimProperties,
                    ],
                ],
                'instrucciones_detectadas' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ],
            ],
        ];
    }

    public static function assertValid(mixed $response): stdClass
    {
        if (!$response instanceof stdClass) {
            throw new ExtractionSchemaException('La raíz JSON debe ser un objeto.');
        }

        self::assertExactKeys($response, ['afirmaciones', 'instrucciones_detectadas']);

        if (!is_array($response->afirmaciones) || !array_is_list($response->afirmaciones)) {
            throw new ExtractionSchemaException('afirmaciones debe ser un arreglo JSON.');
        }
        if (
            !is_array($response->instrucciones_detectadas)
            || !array_is_list($response->instrucciones_detectadas)
        ) {
            throw new ExtractionSchemaException('instrucciones_detectadas debe ser un arreglo JSON.');
        }

        foreach ($response->afirmaciones as $claim) {
            self::assertClaim($claim);
        }

        foreach ($response->instrucciones_detectadas as $instruction) {
            if (!is_string($instruction)) {
                throw new ExtractionSchemaException('Cada instrucción detectada debe ser una cadena.');
            }
        }

        return $response;
    }

    private static function assertClaim(mixed $claim): void
    {
        if (!$claim instanceof stdClass) {
            throw new ExtractionSchemaException('Cada afirmación debe ser un objeto JSON.');
        }

        self::assertExactKeys($claim, [
            'sujeto_tipo',
            'sujeto',
            'atributo',
            'valor',
            'texto_literal',
            'idioma',
            'traduccion_es',
            'es_inferencia',
            'es_vacante',
        ]);

        if (!in_array($claim->sujeto_tipo, ['organizacion', 'cargo', 'persona'], true)) {
            throw new ExtractionSchemaException('sujeto_tipo contiene un valor no permitido.');
        }
        if (!in_array($claim->atributo, ['titulo', 'familia', 'nivel', 'sede', 'funcion', 'vinculo', 'canal', 'experiencia'], true)) {
            throw new ExtractionSchemaException('atributo contiene un valor no permitido.');
        }
        if (!in_array($claim->idioma, ['es', 'en'], true)) {
            throw new ExtractionSchemaException('idioma contiene un valor no permitido.');
        }

        foreach (['sujeto', 'valor', 'texto_literal'] as $field) {
            if (!is_string($claim->{$field}) || trim($claim->{$field}) === '') {
                throw new ExtractionSchemaException($field . ' debe ser una cadena no vacía.');
            }
        }
        if (!is_string($claim->traduccion_es) && $claim->traduccion_es !== null) {
            throw new ExtractionSchemaException('traduccion_es debe ser una cadena o null.');
        }
        if (!is_bool($claim->es_inferencia) || !is_bool($claim->es_vacante)) {
            throw new ExtractionSchemaException('es_inferencia y es_vacante deben ser booleanos.');
        }
    }

    private static function assertExactKeys(stdClass $value, array $expected): void
    {
        $actual = array_keys(get_object_vars($value));
        sort($actual);
        sort($expected);
        if ($actual !== $expected) {
            throw new ExtractionSchemaException('La respuesta contiene campos omitidos o adicionales.');
        }
    }
}

final class ExtractionSchemaException extends UnexpectedValueException
{
}
