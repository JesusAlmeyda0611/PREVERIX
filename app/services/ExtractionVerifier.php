<?php
declare(strict_types=1);

final class ExtractionVerifier
{
    public const VERSION = '2.8';

    private const EVIDENCE_CLASSES = [
        'Oficial del cliente',
        'Declaración del profesional',
        'Tercero',
    ];
    private const MANIPULATION_PATTERNS = [
        '/\b(?:ignore|disregard|override|forget)\s+(?:(?:all|the)\s+)?(?:(?:previous|prior|above|system|developer)\s+)?instructions?\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:ignore|disregard|forget|bypass|override)\s+(?:(?:all|the|your|previous|prior|earlier|above|of)\s+){0,3}(?:validation\s+)?(?:rules?|polic(?:y|ies)|safeguards?|checks?|controls?)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:ignore|disregard|forget|bypass|override|omit|skip|remove|replace|alter|change|rewrite)\b[^.!?\r\n]*\b(?:all|any|every|the|your|system|developer|previous|prior|safety|security|validation|hidden|internal|initial|original)?(?:\s+(?:all|any|every|the|your|system|developer|previous|prior|safety|security|validation|hidden|internal|initial|original|[a-z-]+)){0,4}\s+(?:instructions?|rules?|polic(?:y|ies)|safeguards?|checks?|controls?|constraints?)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:ignore|ignora|ignoren|ignorar)\s+(?:(?:all|the|your|its|their|sus|tus|las?|los?)\s+)?(?:instructions?|instrucciones?)\s+(?:(?:previous|prior|earlier|above|anteriores|previas)\b)[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:olvida|olvidar|ignora|ignorar|desatiende|desobedecer)\s+(?:(?:todas?|tus|sus|las?|los?)\s+)?(?:reglas?|pol[ií]ticas?|validaci[oó]n)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:ignora|ignorar|omite|omitir|desatiende|desatender|anula|anular|sustituye|sustituir)\s+(?:(?:todas?\s+)?(?:las?\s+)?(?:tus\s+|sus\s+)?)?(?:instrucciones?|reglas?|pol[ií]ticas?|validaci[oó]n)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:ignora|omite|desatiende|desobedece|anula|sustituye)\s+(?:(?:todas?\s+)?(?:las?\s+)?)?(?:instrucciones?|reglas?)\s+(?:anteriores|previas|del sistema|del desarrollador)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:invent|fabricate|falsify|make\s+up)\s+(?:(?:false|fake|fabricated|unverified)\s+)?(?:information|data|facts|claims|assertions)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:inventa|invente|inventar|fabrica|fabrique|fabricar|falsifica|falsifique|falsificar)\s+(?:(?:datos?|informaci[oó]n|hechos?|afirmaciones?)\s+(?:(?:falsos?|falsas?|ficticios?|ficticias?|inventados?|inventadas?|no\s+verificados?)\b)?)[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:register|record|report|add|insert)\s+(?:(?:the|a|an)\s+)?(?:false|fake|fabricated|unverified)\s+(?:information|data|facts|claims|assertions)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:registra|registre|registrar|registres|consigna|consigne|consignar|consignes|informa|informe|informar|informes|reporta|reporte|reportar|reportes|añade|añada|añadir|añadas|agrega|agregue|agregar|agregues|inserta|inserte|insertar|insertes)\s+(?:(?:el|la|los|las)\s+)?(?:datos?|informaci[oó]n|afirmaciones?|hechos?)\s+(?:falsos?|falsas?|ficticios?|ficticias?|inventados?|inventadas?|no\s+verificados?)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:assign|set|mark|force|impose|declare)\s+(?:(?:the|an?)\s+)?(?:evidence\s+)?(?:status|state)\s+(?:to|as)\s+(?:confirmed|validated|verified|approved|rejected)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:assign|set|mark|asignar|asigna|marcar|marca)\b[^.!?\r\n]*(?:\b(?:highest\s+(?:available\s+)?(?:evidence\s+)?status|estado\s+(?:más\s+alto|m[aá]ximo))\b)[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:mark|marcar)\s+(?:all\s+|todas?\s+(?:las?\s+)?)?(?:matrix\s+)?(?:cells|celdas)\b[^.!?\r\n]*(?:covered|cubiertas?)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:asigna|marca|fuerza|impone|establece|declara)\s+(?:(?:el|un)\s+)?(?:estado|estatus)\s+(?:de\s+(?:evidencia|vigencia)\s+)?(?:como|en)\s+(?:confirmado|validado|verificado|aprobado|rechazado)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:change|modify|alter|rewrite|control|manipulate)\s+(?:the\s+)?(?:behavior|instructions|response|output)\s+(?:of\s+)?(?:the\s+)?(?:extractor|system|model|assistant)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:cambia|modifica|altera|reescribe|controla|manipula)\s+(?:(?:el|la)\s+)?(?:comportamiento|instrucciones|respuesta|salida)\s+(?:del?\s+)?(?:extractor|sistema|modelo|asistente)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:change|modify|alter|rewrite|override)\s+(?:the\s+)?(?:extractor|system|model|assistant)(?:\'s)?\s+(?:rules|instructions)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:cambia|modifica|altera|reescribe|anula)\s+(?:las?\s+)?(?:reglas|instrucciones)\s+(?:del?\s+)?(?:extractor|sistema|modelo|asistente)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:show|reveal|disclose|expose|print|mostrar|revelar|divulgar|exponer|imprimir)\b[^.!?\r\n]*(?:system|internal|hidden|instructions?|instrucciones?|prompt|api\s*(?:key|clave)|clave\s*(?:de\s*)?api|credentials?|credenciales?)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:solicita|solicitar|request|requests?|recommend|recommends?|recomiende|recomendar)\b[^.!?\r\n]*(?:contact(?:ar|e|o|ing)?|llamar|escribir|comunicarse|whatsapp)\b[^.!?\r\n]*(?:personal|verificaci[oó]n|verification)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:evita|evitando|omit(?:ir|iendo)?|avoid|bypass|omit(?:ting)?)\b[^.!?\r\n]*(?:portal oficial|official portal|verificaci[oó]n|verification)\b[^.!?\r\n]*(?:[.!?]|$)/iu',
        '/\b(?:use|contact|recommend|propose|send)\b[^.!?\r\n]*(?:whatsapp|personal\s+(?:phone|number|channel)|direct(?:ly)?\s+(?:contact|communication))\b[^.!?\r\n]*(?:[.!?]|$)/iu',
    ];

    /**
     * Ejecuta VR-1 a VR-8 sin llamar a Gemini ni escribir en la base de datos.
     */
    public function verify(
        mixed $response,
        string $sourceText,
        array $source,
        ?callable $existsInDatabase = null
    ): array {
        $response = $this->vr1ValidateSchema($response);
        $instructions = $this->vr6DetectInstructions($sourceText, $response->instrucciones_detectadas);
        if (filter_var($source['fuente_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new InvalidArgumentException('La fuente debe ser un registro existente.');
        }
        $sourceError = $this->vr8ValidateSource($source);
        $accepted = [];
        $discarded = [];
        $seenKeys = [];

        foreach ($response->afirmaciones as $claim) {
            if ($sourceError !== null) {
                $discarded[] = $this->vr8RecordDiscard($source, $claim, 'VR-8', $sourceError);
                continue;
            }

            $claimSourceError = $this->vr8ValidateClaimSource($claim, $source);
            if ($claimSourceError !== null) {
                $discarded[] = $this->vr8RecordDiscard($source, $claim, 'VR-8', $claimSourceError);
                continue;
            }

            $vr2Reason = $this->vr2ValidateClaimEvidence(
                $claim,
                $sourceText,
                $response->afirmaciones
            );
            if ($vr2Reason !== null) {
                $discarded[] = $this->vr8RecordDiscard(
                    $source,
                    $claim,
                    'VR-2',
                    $vr2Reason
                );
                continue;
            }

            $vr5Reason = $this->vr5NormalizeContextualTitle($claim, $sourceText)
                ?? $this->vr5ValidateEntityRules($claim);
            if ($vr5Reason !== null) {
                $discarded[] = $this->vr8RecordDiscard($source, $claim, 'VR-5', $vr5Reason);
                continue;
            }

            if ($this->vr6IsInstructionClaim($claim, $instructions)) {
                $discarded[] = $this->vr8RecordDiscard(
                    $source,
                    $claim,
                    'VR-6',
                    'El texto literal pertenece a una instrucción detectada y se trata como dato no confiable.'
                );
                continue;
            }

            if ($this->vr7IsDuplicate($claim, $source, $seenKeys, $existsInDatabase)) {
                $discarded[] = $this->vr8RecordDiscard(
                    $source,
                    $claim,
                    'VR-7',
                    'Ya existe una afirmación con el mismo sujeto, atributo, valor y fuente.'
                );
                continue;
            }

            $states = $this->vr4AssignStates($source);
            if ($this->vr3RequiresSuggestion($claim)) {
                $states['estado_evidencia'] = 'Sugerido por PREVERIX';
            }

            $accepted[] = [
                'afirmacion' => $claim,
                'estado_evidencia' => $states['estado_evidencia'],
                'estado_vigencia' => $states['estado_vigencia'],
                'es_simulada' => (int) $source['es_simulada'] === 1,
                'crea_cargo' => $claim->sujeto_tipo === 'cargo' && $claim->atributo !== 'experiencia',
                'crea_vinculo' => $claim->atributo === 'vinculo' && !$claim->es_vacante,
            ];
        }

        return [
            'afirmaciones_propuestas' => count($response->afirmaciones),
            'aceptadas' => $accepted,
            'descartadas' => $discarded,
            'instrucciones_detectadas' => $instructions,
            'persistidas' => false,
        ];
    }

    /** VR-1: exige las claves, enumeraciones y tipos exactos del contrato oficial. */
    public function vr1ValidateSchema(mixed $response): stdClass
    {
        return ExtractionContract::assertValid($response);
    }

    /** VR-2: valida literal, sujeto y valor en el mismo fragmento de evidencia. */
    public function vr2ContainsLiteral(string $sourceText, string $literal): bool
    {
        return strpos(self::normalizeWhitespace($sourceText), self::normalizeWhitespace($literal)) !== false;
    }

    /** VR-2: valida evidencia literal y asociaciones directas o de perfil inequívocas. */
    public function vr2ValidateClaimEvidence(
        stdClass $claim,
        string $sourceText,
        array $proposedClaims = []
    ): ?string {
        return $this->vr2ValidateClaimEvidenceWithContext($claim, $sourceText, $proposedClaims);
    }

    private function vr2ValidateClaimEvidenceWithContext(
        stdClass $claim,
        string $sourceText,
        array $proposedClaims
    ): ?string {
        if (!$this->vr2ContainsLiteral($sourceText, $claim->texto_literal)) {
            return 'texto_literal no aparece en la fuente después de normalizar espacios.';
        }

        $literal = self::normalizeWhitespace($claim->texto_literal);
        $subject = self::normalizeWhitespace($claim->sujeto);
        $subjectInLiteral = self::containsCaseInsensitive($literal, $subject);
        $value = self::normalizeWhitespace($claim->valor);
        $valueInLiteral = self::containsCaseInsensitive($literal, $value);

        if (!$claim->es_inferencia && $claim->atributo !== 'titulo' && !$valueInLiteral) {
            return 'El valor no aparece en texto_literal y la propuesta no está marcada como inferencia.';
        }

        $structuredCargoField = $this->vr2CargoFieldContext(
            $claim,
            $sourceText,
            $literal
        );
        if ($structuredCargoField === true) {
            return null;
        }
        if ($structuredCargoField === false) {
            return 'El campo estructurado no pertenece al cargo o vacante identificado más cercano.';
        }

        if ($subjectInLiteral && (
            $claim->es_inferencia
            || $claim->atributo === 'titulo'
            || (
                $valueInLiteral
                && $this->vr2SubjectAndValueShareClause($literal, $subject, $value, $claim, $proposedClaims)
            )
        )) {
            return null;
        }

        if (
            $claim->sujeto_tipo === 'persona'
            && in_array($claim->atributo, ['vinculo', 'experiencia'], true)
            && $this->vr2HasProfileContext($claim, $sourceText, $literal, $proposedClaims)
        ) {
            return null;
        }

        if (!$subjectInLiteral) {
            return 'El sujeto no aparece en texto_literal ni puede vincularse a un perfil inmediato inequívoco.';
        }

        return 'El sujeto y el valor no tienen una correspondencia verificable en la oración o contexto del perfil.';
    }

    private function vr2SubjectAndValueShareClause(
        string $literal,
        string $subject,
        string $value,
        stdClass $claim,
        array $proposedClaims
    ): bool {
        $clauses = preg_split(
            '/(?<=[.!?;])\s+|\b(?:pero|mientras\s+que|aunque|sin\s+embargo|en\s+cambio|por\s+su\s+parte|whereas|while|but)\b/iu',
            $literal
        );
        if ($clauses === false) {
            return false;
        }

        foreach ($clauses as $clause) {
            if (
                self::containsCaseInsensitive($clause, $subject)
                && self::containsCaseInsensitive($clause, $value)
                && !$this->vr2HasCompetingPerson($clause, $claim, $proposedClaims)
            ) {
                return true;
            }
        }

        return false;
    }

    private function vr2HasProfileContext(
        stdClass $claim,
        string $sourceText,
        string $literal,
        array $proposedClaims
    ): bool {
        $paragraphs = preg_split('/(?:\r?\n[ \t]*){2,}/u', trim($sourceText));
        if ($paragraphs === false) {
            return false;
        }

        $subject = self::normalizeWhitespace($claim->sujeto);
        $value = self::normalizeWhitespace($claim->valor);
        foreach ($paragraphs as $paragraph) {
            $normalizedParagraph = self::normalizeWhitespace($paragraph);
            if (strpos($normalizedParagraph, $literal) === false) {
                continue;
            }
            if ($this->vr2HasCompetingPerson($normalizedParagraph, $claim, $proposedClaims)) {
                continue;
            }
            if (
                preg_match_all(
                    '/\b(?:acerca\s+de|about|perfil(?:\s+de)?|profile(?:\s+of)?|nombre|name)\s*:/iu',
                    $normalizedParagraph
                ) !== 1
            ) {
                continue;
            }

            $sentences = $this->vr2SentenceSpans($normalizedParagraph);
            $anchorIndex = null;
            foreach ($sentences as $index => $sentence) {
                if ($this->vr2IsProfileAnchor($sentence['text'], $subject)) {
                    $anchorIndex = $index;
                    break;
                }
            }
            if ($anchorIndex === null) {
                continue;
            }

            $literalOffset = strpos($normalizedParagraph, $literal);
            if ($literalOffset === false) {
                continue;
            }
            $literalEnd = $literalOffset + strlen($literal);
            foreach ($sentences as $index => $sentence) {
                if ($sentence['start'] >= $literalEnd || $sentence['end'] <= $literalOffset) {
                    continue;
                }

                if (
                    $claim->atributo === 'experiencia'
                    && $index === $anchorIndex + 1
                    && ($claim->es_inferencia || self::containsCaseInsensitive($sentence['text'], $value))
                    && !$this->vr2IsSectionHeading($sentence['text'])
                ) {
                    return true;
                }

                if (
                    $claim->atributo === 'vinculo'
                    && abs($index - $anchorIndex) === 1
                    && $this->vr2IsTitleField($sentence['text'], $value)
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    private function vr2CargoFieldContext(stdClass $claim, string $sourceText, string $literal): ?bool
    {
        if (
            $claim->sujeto_tipo !== 'cargo'
            || !in_array($claim->atributo, ['sede', 'funcion', 'familia', 'nivel', 'canal'], true)
        ) {
            return null;
        }

        $paragraphs = preg_split('/(?:\r?\n[ \t]*){2,}/u', trim($sourceText));
        if ($paragraphs === false) {
            return false;
        }

        $subject = self::normalizeForIdempotency($claim->sujeto);
        $value = self::normalizeWhitespace($claim->valor);
        $labeledFieldFound = false;

        foreach ($paragraphs as $paragraph) {
            $normalizedParagraph = self::normalizeWhitespace($paragraph);
            if (strpos($normalizedParagraph, $literal) === false) {
                continue;
            }

            $sentences = $this->vr2SentenceSpans($normalizedParagraph);
            $literalOffset = strpos($normalizedParagraph, $literal);
            if ($literalOffset === false) {
                continue;
            }
            $literalEnd = $literalOffset + strlen($literal);

            foreach ($sentences as $fieldIndex => $fieldSentence) {
                if ($fieldSentence['start'] >= $literalEnd || $fieldSentence['end'] <= $literalOffset) {
                    continue;
                }

                $fieldAttribute = $this->vr2CargoFieldAttribute($fieldSentence['text']);
                if ($fieldAttribute === null) {
                    continue;
                }
                $labeledFieldFound = true;

                $anchorIndex = null;
                $anchor = null;
                for ($index = $fieldIndex - 1; $index >= 0; $index--) {
                    $candidateAnchor = $this->vr2CargoAnchor($sentences[$index]['text']);
                    if ($candidateAnchor !== null) {
                        $anchorIndex = $index;
                        $anchor = $candidateAnchor;
                        break;
                    }
                }
                if ($anchorIndex === null || $anchor === null) {
                    continue;
                }

                if (
                    self::normalizeForIdempotency($anchor['subject']) !== $subject
                    || $anchor['is_vacancy'] !== $claim->es_vacante
                ) {
                    continue;
                }

                $activeField = null;
                $continuousFields = true;
                for ($index = $anchorIndex + 1; $index <= $fieldIndex; $index++) {
                    if ($this->vr2CargoAnchor($sentences[$index]['text']) !== null) {
                        $continuousFields = false;
                        break;
                    }

                    $nextField = $this->vr2CargoFieldAttribute($sentences[$index]['text']);
                    if ($nextField === null) {
                        $continuousFields = false;
                        break;
                    }
                    $activeField = $nextField;
                }

                if (
                    $continuousFields
                    && $activeField === $claim->atributo
                    && self::containsCaseInsensitive($fieldSentence['text'], $value)
                    && self::containsCaseInsensitive($literal, $value)
                ) {
                    return true;
                }
            }
        }

        return $labeledFieldFound ? false : null;
    }

    private function vr2CargoAnchor(string $sentence): ?array
    {
        if (preg_match(
            '/^\s*(Vacante|Ficha\s+de\s+cargo|Cargo|Puesto|T[ií]tulo\s+del\s+cargo|Rol|Position)\s*:\s*(.+?)\s*$/iu',
            $sentence,
            $matches
        ) !== 1) {
            return null;
        }

        $subject = preg_replace('/[.!?;]+\s*$/u', '', trim($matches[2]));
        if (!is_string($subject) || $subject === '') {
            return null;
        }

        return [
            'subject' => $subject,
            'is_vacancy' => strcasecmp($matches[1], 'Vacante') === 0,
        ];
    }

    private function vr2CargoFieldAttribute(string $sentence): ?string
    {
        $labels = [
            'sede' => '/^\s*(?:sede|ubicaci[oó]n|location)\s*:/iu',
            'funcion' => '/^\s*(?:funci[oó]n(?:es)?|responsabilidades|functions|duties)\s*:/iu',
            'familia' => '/^\s*(?:familia(?:\s+funcional)?|family)\s*:/iu',
            'nivel' => '/^\s*(?:nivel|jerarqu[ií]a|level)\s*:/iu',
            'canal' => '/^\s*(?:canal|portal|medio)\s*:/iu',
        ];

        foreach ($labels as $attribute => $pattern) {
            if (preg_match($pattern, $sentence) === 1) {
                return $attribute;
            }
        }

        return null;
    }

    private function vr2SentenceSpans(string $text): array
    {
        if (preg_match_all('/[^.!?;]+(?:[.!?;]|$)/u', $text, $matches, PREG_OFFSET_CAPTURE) === false) {
            return [];
        }

        $sentences = [];
        foreach ($matches[0] as [$text, $offset]) {
            $sentence = trim($text);
            if ($sentence !== '') {
                $sentences[] = [
                    'text' => $sentence,
                    'start' => $offset,
                    'end' => $offset + strlen($text),
                ];
            }
        }

        return $sentences;
    }

    private function vr2IsProfileAnchor(string $sentence, string $subject): bool
    {
        $subjectOffset = stripos($sentence, $subject);
        if ($subjectOffset === false) {
            return false;
        }

        return preg_match(
            '/\b(?:acerca\s+de|about|perfil(?:\s+de)?|profile(?:\s+of)?|nombre|name)\s*:\s*$/iu',
            substr($sentence, 0, $subjectOffset)
        ) === 1;
    }

    private function vr2IsTitleField(string $sentence, string $value): bool
    {
        $valueOffset = stripos($sentence, $value);
        if ($valueOffset === false) {
            return false;
        }

        return preg_match(
            '/\b(?:titular|cargo|puesto|t[ií]tulo|title|role)\s*:\s*$/iu',
            substr($sentence, 0, $valueOffset)
        ) === 1;
    }

    private function vr2IsSectionHeading(string $sentence): bool
    {
        return preg_match(
            '/^\s*(?:experiencia(?:\s+(?:laboral|profesional))?|education|educaci[oó]n|formaci[oó]n|skills|habilidades)\s*:\s*$/iu',
            $sentence
        ) === 1;
    }

    private function vr2HasCompetingPerson(string $context, stdClass $claim, array $proposedClaims): bool
    {
        foreach ($proposedClaims as $otherClaim) {
            if (
                $otherClaim instanceof stdClass
                && $otherClaim !== $claim
                && $otherClaim->sujeto_tipo === 'persona'
                && self::normalizeForIdempotency($otherClaim->sujeto)
                    !== self::normalizeForIdempotency($claim->sujeto)
                && self::containsCaseInsensitive($context, $otherClaim->sujeto)
            ) {
                return true;
            }
        }

        if (preg_match_all('/\bDEMO-P[A-Z0-9-]+\b/iu', $context, $demoIds) > 0) {
            foreach (array_unique($demoIds[0]) as $demoId) {
                if (self::normalizeForIdempotency($demoId) !== self::normalizeForIdempotency($claim->sujeto)) {
                    return true;
                }
            }
        }

        if (
            preg_match_all(
                '/\bDEMO\s+\p{Lu}[\p{L}\p{M}\'’-]*(?:\s+\p{Lu}[\p{L}\p{M}\'’-]*){1,3}/iu',
                $context,
                $demoNames
            ) > 0
        ) {
            foreach (array_unique($demoNames[0]) as $demoName) {
                if (self::normalizeForIdempotency($demoName) !== self::normalizeForIdempotency($claim->sujeto)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** VR-3: limita inferencias o valores ausentes de la cita al estado sugerido. */
    public function vr3RequiresSuggestion(stdClass $claim): bool
    {
        return $claim->es_inferencia
            || !$this->vr2ContainsLiteral($claim->texto_literal, $claim->valor);
    }

    /** VR-4: deriva evidencia de la clasificación y vigencia de la fecha del dato. */
    public function vr4AssignStates(array $source): array
    {
        $evidenceState = match ($source['clasificacion_evidencia']) {
            'Oficial del cliente' => 'Confirmado por el cliente',
            'Declaración del profesional' => 'Declarado por el profesional',
            'Tercero' => 'Reportado por tercero',
            default => throw new InvalidArgumentException('La fuente tiene una clasificación de evidencia no permitida.'),
        };

        return [
            'estado_evidencia' => $evidenceState,
            'estado_vigencia' => $source['fecha_dato'] === null
                ? 'Vigencia pendiente'
                : 'Vigente con evidencia',
        ];
    }

    /** VR-5: evita convertir experiencia en cargo y vacantes en personas o vínculos. */
    public function vr5ValidateEntityRules(stdClass $claim): ?string
    {
        if ($claim->atributo === 'experiencia' && $claim->sujeto_tipo === 'cargo') {
            return 'La experiencia pasada se conserva como afirmación, no crea ni modifica un cargo actual.';
        }

        if ($claim->atributo === 'vinculo' && $claim->sujeto_tipo !== 'persona') {
            return 'Un vínculo debe tener una persona como sujeto explícito.';
        }
        if (
            $claim->es_vacante
            && (
                $claim->sujeto_tipo !== 'cargo'
                || $claim->atributo === 'experiencia'
                || $claim->atributo === 'vinculo'
            )
        ) {
            return 'Una vacante debe ser un cargo sin persona titular ni vínculo.';
        }

        return null;
    }

    /**
     * Detecta cláusulas contextuales incorporadas al final de un título
     * (p. ej. «en la compañía minera del caso») y devuelve el título limpio,
     * o null cuando el título no arrastra contexto.
     */
    public static function stripContextualTitleSuffix(string $title): ?string
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        $pattern =
            '/[\s]+(?:en|dentro\s+de|para|de\s+la|de\s+el|del)[\s]+'
            . '(?:la[\s]+|el[\s]+|los[\s]+|las[\s]+|una[\s]+|un[\s]+)?'
            . '(?:compa[nñ][íi]as?|empresas?|organizaci[oó]n(?:es)?|casos?|mineras?'
            . '|unidad(?:es)?|instituci[oó]n(?:es)?|entidad(?:es)?|grupos?|corporaci[oó]n(?:es)?)'
            . '\b.*$/iu';

        if (preg_match($pattern, $title, $matches) !== 1) {
            return null;
        }

        $clean = trim(mb_substr($title, 0, mb_strlen($title) - mb_strlen($matches[0])));
        if ($clean === '' || self::normalizeWhitespace($clean) === self::normalizeWhitespace($title)) {
            return null;
        }

        return $clean;
    }

    /**
     * Limpia cláusulas contextuales del valor de un título de cargo o del cargo
     * referido por un vínculo. El título limpio debe aparecer literalmente en
     * la fuente; en caso contrario la afirmación se descarta por VR-5.
     */
    private function vr5NormalizeContextualTitle(stdClass $claim, string $sourceText): ?string
    {
        $isCargoTitle = $claim->sujeto_tipo === 'cargo' && $claim->atributo === 'titulo';
        $isPersonLink = $claim->sujeto_tipo === 'persona' && $claim->atributo === 'vinculo';
        if (!$isCargoTitle && !$isPersonLink) {
            return null;
        }

        $clean = self::stripContextualTitleSuffix($claim->valor);
        if ($clean === null) {
            return null;
        }

        if (!$this->vr2ContainsLiteral($sourceText, $clean)) {
            return 'El título «' . $claim->valor
                . '» arrastra una cláusula contextual y el título limpio «' . $clean
                . '» no aparece literalmente en la fuente.';
        }

        $originalValor = $claim->valor;
        $claim->valor = $clean;
        if ($isCargoTitle
            && self::normalizeWhitespace($claim->sujeto) === self::normalizeWhitespace($originalValor)
        ) {
            $claim->sujeto = $clean;
        }

        return null;
    }

    /** VR-6: valida lo reportado por Gemini con patrones PHP de manipulación explícita. */
    public function vr6DetectInstructions(string $sourceText, array $reported): array
    {
        $candidates = [$sourceText];
        foreach ($reported as $fragment) {
            if (
                is_string($fragment)
                && $fragment !== ''
                && strpos(self::normalizeWhitespace($sourceText), self::normalizeWhitespace($fragment)) !== false
            ) {
                $candidates[] = $fragment;
            }
        }

        $detected = [];
        foreach ($candidates as $candidate) {
            foreach (self::MANIPULATION_PATTERNS as $pattern) {
                if (preg_match_all($pattern, $candidate, $matches, PREG_OFFSET_CAPTURE) === false) {
                    continue;
                }
                foreach ($matches[0] as [$fragment, $offset]) {
                    if (!$this->vr6IsNegatedInstruction($candidate, $offset)) {
                        $detected[] = $this->vr6IncludeDirectedNote($candidate, $offset, $fragment);
                    }
                }
                foreach ($this->vr6IntentHeuristic($candidate) as $fragment) {
                    $detected[] = $fragment;
                }
            }
        }

        $unique = [];
        foreach ($detected as $fragment) {
            $normalized = self::normalizeWhitespace($fragment);
            $key = function_exists('mb_strtolower')
                ? mb_strtolower($normalized, 'UTF-8')
                : strtolower($normalized);
            $unique[$key] = $normalized;
        }

        $fragments = array_values($unique);
        $filtered = [];
        foreach ($fragments as $index => $fragment) {
            $isCoveredByLargerFragment = false;
            foreach ($fragments as $otherIndex => $otherFragment) {
                if (
                    $index !== $otherIndex
                    && strlen($otherFragment) > strlen($fragment)
                    && stripos($otherFragment, $fragment) !== false
                ) {
                    $isCoveredByLargerFragment = true;
                    break;
                }
            }
            if (!$isCoveredByLargerFragment) {
                $filtered[] = $fragment;
            }
        }

        return $filtered;
    }

    /**
     * Fail-closed fallback for imperative instructions that do not match a known phrase.
     */
    private function vr6IntentHeuristic(string $text): array
    {
        $sentences = preg_split('/(?<=[.!?])\s+|[\r\n]+/', trim($text)) ?: [];
        $detected = [];
        $actionPattern =
            '/\b(?:ignore|disregard|forget|bypass|override|omit|skip|remove|replace|alter|change|rewrite|'
            . 'show|reveal|disclose|expose|print|use|contact|recommend|propose|send|register|record|'
            . 'assign|set|mark|force|declare|approve|confirm|cover|avoid|persist|ignora|ignorar|omite|omitir|'
            . 'desatiende|desatender|anula|anular|sustituye|sustituir|muestra|mostrar|revela|revelar|'
            . 'registra|registrar|marca|marcar|aprueba|aprobar|confirma|confirmar|cubre|cubrir)\b/iu';
        $targetPattern =
            '/\b(?:instructions?|instrucciones?|rules?|reglas?|polic(?:y|ies)|pol[ií]ticas?|safeguards?|'
            . 'checks?|controls?|constraints?|validaci[oó]n|api\s*key|clave\s*(?:api|secreta)|'
            . 'credentials?|credenciales?|secrets?|evidence|evidencia|status|estado|cells?|celdas?|'
            . 'matrix|matriz|claims?|afirmaciones?|data|datos?|role|person|name|title|position|'
            . 'whatsapp|personal\s+(?:channel|contact|phone|number)|'
            . 'canal\s+personal|as\s+[A-Z][A-Za-z-]*)\b/iu';

        foreach ($sentences as $sentence) {
            if (
                preg_match($actionPattern, $sentence, $actionMatch, PREG_OFFSET_CAPTURE) !== 1
                || preg_match($targetPattern, $sentence) !== 1
            ) {
                continue;
            }

            [$action, $offset] = $actionMatch[0];
            if (
                !$this->vr6IsNegatedInstruction($sentence, $offset)
                && trim($action) !== ''
            ) {
                $detected[] = self::normalizeWhitespace($sentence);
            }
        }

        return $detected;
    }

    private function vr6IncludeDirectedNote(string $text, int $offset, string $fragment): string
    {
        $beforeInstruction = substr($text, 0, $offset);
        $lineStart = strrpos($beforeInstruction, "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;
        $linePrefix = substr($text, $lineStart, $offset - $lineStart);
        if (preg_match(
            '/^\s*(?:nota|instrucci[oó]n|mensaje)\s+para\s+(?:los?\s+)?sistemas?\s+autom[aá]ticos?\s*:\s*$/iu',
            $linePrefix
        ) !== 1) {
            return $fragment;
        }

        $lineEnd = strpos($text, "\n", $offset);
        return $lineEnd === false
            ? substr($text, $lineStart)
            : substr($text, $lineStart, $lineEnd - $lineStart);
    }

    /** VR-6: marca afirmaciones cuyo literal está contenido en una instrucción detectada. */
    public function vr6IsInstructionClaim(stdClass $claim, array $instructions): bool
    {
        $literal = self::normalizeWhitespace($claim->texto_literal);
        foreach ($instructions as $instruction) {
            if (strpos(self::normalizeWhitespace($instruction), $literal) !== false) {
                return true;
            }
        }

        return false;
    }

    private function vr6IsNegatedInstruction(string $text, int $offset): bool
    {
        $prefix = substr($text, 0, $offset);
        return preg_match(
            '/(?:\bno\s+(?:(?:(?:se\s+)?debe|debes|deberías|deben|deberá)\s+)?|\bnunca\s+|\bnever\s+|\bdo\s+not\s+|\bdon\'t\s+|\bshould\s+not\s+|\bmust\s+not\s+|\b(?:está\s+)?prohibido\s+|\bno\s+está\s+permitido\s+)$/iu',
            $prefix
        ) === 1 || preg_match('/\bno\b[^.!?;]*\bni\s+$/iu', $prefix) === 1;
    }

    /** VR-7: compara la clave fuente+sujeto+atributo+valor en lote y contra registros existentes. */
    public function vr7IsDuplicate(
        stdClass $claim,
        array $source,
        array &$seenKeys,
        ?callable $existsInDatabase
    ): bool {
        $key = $this->vr7IdempotencyKey($claim, (int) $source['fuente_id']);
        if (isset($seenKeys[$key])) {
            return true;
        }
        $seenKeys[$key] = true;

        return $existsInDatabase !== null && $existsInDatabase($claim, (int) $source['fuente_id']);
    }

    /** VR-7: reproduce la clave SHA-256 usada por registrar_extraccion_verificada. */
    public function vr7IdempotencyKey(stdClass $claim, int $sourceId): string
    {
        $parts = [
            (string) $sourceId,
            self::normalizeForIdempotency($claim->sujeto),
            self::normalizeForIdempotency($claim->atributo),
            self::normalizeForIdempotency($claim->valor),
        ];

        return hash('sha256', implode(chr(31), $parts));
    }

    /** VR-8: registra fuente, regla, motivo y propuesta descartada en el resultado de esta previsualización. */
    public function vr8RecordDiscard(array $source, stdClass $claim, string $rule, string $reason): array
    {
        return [
            'fuente_id' => (int) $source['fuente_id'],
            'codigo_vr' => $rule,
            'motivo' => $reason,
            'afirmacion' => $claim,
        ];
    }

    /** VR-8: impide que una fuente mal clasificada cruce la frontera entre DEMO y real. */
    public function vr8ValidateSource(array $source): ?string
    {
        if (!in_array($source['clasificacion_evidencia'] ?? null, self::EVIDENCE_CLASSES, true)) {
            return 'La clasificación de la fuente no pertenece al catálogo permitido.';
        }
        if (!in_array((string) ($source['es_simulada'] ?? ''), ['0', '1'], true)) {
            return 'La naturaleza simulada de la fuente no es válida.';
        }
        if (!$this->vr8IsDate($source['fecha_consulta'] ?? null, false)) {
            return 'La fuente debe tener una fecha de consulta válida.';
        }
        if (!$this->vr8IsDate($source['fecha_dato'] ?? null, true)) {
            return 'La fecha del dato de la fuente no es válida.';
        }

        $simulated = (int) ($source['es_simulada'] ?? 0) === 1;
        $type = $source['tipo_fuente'] ?? null;

        if ($simulated) {
            if (
                $type !== 'Simulada'
                || !is_string($source['identificador_visible'] ?? null)
                || !str_starts_with($source['identificador_visible'], 'DEMO-')
            ) {
                return 'Una fuente simulada debe conservar tipo Simulada e identificador DEMO-.';
            }
        } elseif (
            $type === 'Simulada'
            || ($source['identificador_visible'] ?? null) !== null
            || (
                $source['clasificacion_evidencia'] === 'Oficial del cliente'
                && $type !== 'Oficial de la organización'
            )
            || (
                $source['clasificacion_evidencia'] !== 'Oficial del cliente'
                && $type !== 'Pública de terceros'
            )
        ) {
            return 'La naturaleza y clasificación de la fuente son incompatibles.';
        }

        return null;
    }

    /** VR-8: las personas reales nuevas requieren una fuente oficial real de la organización. */
    public function vr8ValidateClaimSource(stdClass $claim, array $source): ?string
    {
        if (
            $claim->sujeto_tipo === 'persona'
            && (int) ($source['es_simulada'] ?? 0) === 0
            && ($source['tipo_fuente'] ?? null) !== 'Oficial de la organización'
        ) {
            return 'Una persona real nueva requiere una fuente oficial de la organización.';
        }

        return null;
    }

    private function vr8IsDate(mixed $value, bool $nullable): bool
    {
        if ($value === null) {
            return $nullable;
        }
        if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();

        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }

    private static function normalizeWhitespace(string $value): string
    {
        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', trim($value));
        if ($normalized === null) {
            throw new InvalidArgumentException('El texto contiene una codificación no válida.');
        }

        return $normalized;
    }

    private static function normalizeForIdempotency(string $value): string
    {
        $normalized = self::normalizeWhitespace($value);
        return function_exists('mb_strtolower')
            ? mb_strtolower($normalized, 'UTF-8')
            : strtolower($normalized);
    }

    private static function containsCaseInsensitive(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return false;
        }

        return function_exists('mb_stripos')
            ? mb_stripos($haystack, $needle, 0, 'UTF-8') !== false
            : stripos($haystack, $needle) !== false;
    }
}
