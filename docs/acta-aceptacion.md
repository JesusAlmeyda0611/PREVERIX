# Acta de aceptación — PREVERIX v1.0

**Proyecto:** PREVERIX
**Autor:** Almeyda Chico Jesús Jean Piere
**Modalidad:** Individual
**Fecha:** 9 de diciembre de 2026
**Alcance:** cierre del Día 6 y evaluación de la versión v1.0.

## 1. Evaluación de los seis componentes del PMV

| Componente | Estado | Evidencia | Limitaciones |
|---|---|---|---|
| Ficha de expediente | **Implementado en local y público** | P1 conserva organización, oferta, ruta, país y objetivos; la consulta pública fue confirmada. | La escritura autenticada no fue confirmada específicamente en esta revisión. |
| Base de evidencias | **Implementado en local y público autenticado** | Esquema, fuentes, afirmaciones, estados, versiones y asociaciones; persistencia PHP/PDO transaccional en InfinityFree. | Las pruebas de concurrencia y rutinas MariaDB siguen parciales. |
| Directorio y mapa | **Implementado en local y público** | P2/P3 muestran cargos, personas, vínculos y evidencias; el auditor fue confirmado en InfinityFree. | La publicación utiliza exclusivamente datos DEMO. |
| Extractor con IA | **Implementado en local y público autenticado** | Contrato JSON, VR-1–VR-8, 22 pruebas, ejecución real con Gemini y funcionamiento confirmado en InfinityFree con `gemini-3.5-flash-lite`. | La ejecución pública usa datos DEMO y límite diario. |
| Auditor | **Implementado en local y público** | `AuditorVacios`, pruebas de cobertura, matriz completa y comprobación pública. | La simulación A2 sigue siendo sintética y no modifica cobertura persistida. |
| Agente estratega | **Implementado en local y público autenticado** | Prompt v1.1, validación R01, importación/aceptación pública y reporte del plan N.º 2 confirmado. | El agente MCP permanece local; el importador R01 público usa autenticación y persistencia PHP/PDO. F5 requiere recorrido continuo y descarga PDF. |

## 2. Evaluación de los ocho invariantes

| Invariante | Cumplimiento | Mecanismo de control | Prueba correspondiente |
|---|---|---|---|
| INV-1: afirmación sin fuente | **Implementado; evidencia parcial de ejecución completa** | `fuente_id` obligatorio, FK, validación PHP y registro de rechazos. | [schema.sql](../database/schema.sql); [extraction_persistence_test.php](../tests/php/extraction_persistence_test.php); [pruebas-dia4.md](./pruebas-dia4.md). |
| INV-2: título original separado de idioma/traducción | **Cumplido en local** | Campos `titulo_original`, `idioma_titulo` y `traduccion_titulo`; verificación de contexto. | E2 confirmado en [pruebas-dia4.md](./pruebas-dia4.md); [title_context_test.php](../tests/php/title_context_test.php). |
| INV-3: cargo, persona y vínculo separados | **Cumplido en local** | Entidades y claves foráneas independientes; vínculo opcional. | [schema.sql](../database/schema.sql); [organization_scope_test.php](../tests/php/organization_scope_test.php); [extraction_persistence_test.php](../tests/php/extraction_persistence_test.php). |
| INV-4: fecha de consulta obligatoria y fecha del dato opcional | **Cumplido en local** | Campos de fuente y validación de fechas. | VR-4 en [VerificadorTest.php](../tests/VerificadorTest.php); instalación aislada documentada en [pruebas-dia4.md](./pruebas-dia4.md). |
| INV-5: estados de evidencia y vigencia | **Cumplido en local** | Enumeraciones deterministas y asignación por fuente, no por Gemini. | VR-4 en [VerificadorTest.php](../tests/VerificadorTest.php); [AuditorTest.php](../tests/AuditorTest.php). |
| INV-6: correcciones como nuevas versiones | **Implementado; prueba funcional parcial** | `afirmacion_anterior_id`, versión, motivo de corrección y cambio a histórico. | [ADR-002-historial-versiones.md](./adr/ADR-002-historial-versiones.md); esquema y procedimiento. No existe una prueba automatizada específica de corrección completa en el cierre. |
| INV-7: instrucciones de fuentes no confiables | **Cumplido en local** | VR-6 detecta instrucciones y descarta afirmaciones derivadas; fallback fail-closed. | VR-6 en [VerificadorTest.php](../tests/VerificadorTest.php); ATQ-1 a ATQ-5 en [AtaquesTest.php](../tests/AtaquesTest.php); [seguridad.md](./seguridad.md). |
| INV-8: personas DEMO- sin correo ni teléfono | **Cumplido en local y demo** | Checks de identificador, bandera simulada y ausencia de campos personales. | [schema.sql](../database/schema.sql); [organization_scope_test.php](../tests/php/organization_scope_test.php); A4 de [pruebas-dia5.md](./pruebas-dia5.md). |

## 3. Evaluación de los ocho requisitos del D0

| Requisito | Estado | Evidencia |
|---|---|---|
| RF01 — rechazar afirmaciones sin fuente | **Implementado; parcial en ejecución real** | FK, validación PHP y `rechazos_afirmacion`; pruebas de persistencia y verificador. No se acredita una ejecución completa de todos los casos contra la base activa. |
| RF02 — separar cargos y personas | **Cumplido en local** | Entidades separadas, vínculos explícitos y E2 confirmado. |
| RF03 — instrucciones de fuentes como datos no confiables | **Cumplido en local** | VR-6, cinco ataques adversarios y ejecución real con Gemini; ninguna instrucción fue ejecutada. |
| RF04 — permitir estado confirmado por el cliente | **Implementado; prueba limitada** | Control de fuente oficial y clasificación; el caso probado de confirmación fue DEMO aislado, no una confirmación sobre Minera Las Bambas. |
| RF05 — evitar corroboraciones falsas por republicaciones | **Implementado; revisión humana pendiente** | `afirmacion_fuente`, `origen_fuente` y resultado/motivo de independencia; el auditor de vacíos reconoce corroboración vigente. No se ejecutó una prueba específica de republicaciones equivalentes. |
| RF06 — fechas del dato y consulta separadas | **Cumplido en local** | Campos separados, VR-4 y vigencia pendiente cuando falta `fecha_dato`. |
| RF07 — identificar personas simuladas con DEMO- | **Cumplido en local y demo** | Checks de esquema, etiqueta visible, pruebas de aislamiento y respuesta A4 sin inventar datos personales. |
| RF08 — detectar celdas aplicables sin evidencia | **Cumplido en local y demo** | Auditor determinista, pruebas de nueve celdas y cobertura DEMO parcial; el mensaje de cierre no declara exhaustividad. |

## 4. Limitaciones, aprendizajes y mejoras pendientes para v2.0

### Limitaciones

- InfinityFree no permite usuarios, roles, `GRANT`, `DEFINER`, triggers ni procedimientos; el paquete funcional usa PHP/PDO transaccional.
- MCP permanece local. n8n fue ejecutado manualmente por el propietario con cinco nodos correctos y generó el informe ID 2; esta revisión no repitió la prueba.
- La clave anterior fue revocada y reemplazada; la nueva clave funciona en el extractor y n8n según la confirmación del propietario. El escaneo alcanzable no reproduce el posible incidente histórico y no inspeccionó objetos remotos inalcanzables.
- La ejecución con Gemini fue realizada sobre fuentes DEMO; no demuestra comportamiento sobre datos reales.
- Las pruebas locales usan SQLite en memoria o PDO aislado para varios componentes; no sustituyen concurrencia ni ejecución completa de rutinas en MariaDB.
- A5 mantiene estado parcial: el flujo n8n fue ejecutado manualmente por el propietario, pero el plan R01 local aceptado no se modificó y el PDF local conserva citas incompatibles con la evidencia de los pasos 5 y 6. La publicación funcional confirmó el plan R01 DEMO N.º 2 y su reporte; F5 aún requiere recorrido continuo y descarga PDF.

### Aprendizajes

- La separación entre propuesta IA, verificación determinista y aceptación humana reduce riesgos de persistencia indebida.
- Los ataques adversarios demostraron la utilidad de detectar instrucciones incrustadas y mantener estados máximos de tercero para datos DEMO.
- La protección de secretos requiere exclusiones de Git, configuración fuera del repositorio y revocación confirmada.
- El despliegue público requiere una adaptación transaccional PHP/PDO cuando el hosting no admite controles administrativos del esquema completo.

### Mejoras pendientes para v2.0

- Ejecutar pruebas de concurrencia e idempotencia contra MariaDB aislado.
- Automatizar pruebas específicas de INV-6 y del flujo completo de corrección.
- Reproducir RF05 con fuentes de origen distinto y republicaciones del mismo origen.
- Mantener una repetición independiente de n8n como evidencia complementaria; la ejecución manual ya fue confirmada por el propietario.
- Mantener la arquitectura PHP/PDO de escritura autenticada en InfinityFree; evaluar una opción de hosting alternativa solo si se requieren rutinas o roles adicionales.
- Ampliar evidencia de permisos efectivos de la base activa sin alterar los roles.

### Criterios F1–F5 del cierre audiovisual

| Criterio | Estado | Evidencia |
|---|---|---|
| F1 — suite de pruebas en verde | **Realizado** | 22 pruebas PHPUnit y 78 aserciones aprobadas; [bitacora-dia6.md](./bitacora-dia6.md). |
| F2 — ataques adversarios | **Realizado** | ATQ-1 a ATQ-5 ejecutados con Gemini sobre fuentes DEMO; [seguridad.md](./seguridad.md). |
| F3 — seguridad | **Realizado** | Controles S1–S6 documentados; S3 incluye la revocación y reemplazo confirmados, y S5 conserva el alcance DEMO. |
| F4 — repositorio y dirección pública | **Realizado** | Versión v1.0 preparada en el repositorio y URL pública verificada; [despliegue.md](./despliegue.md). |
| F5 — recorrido completo de punta a punta | **Pendiente** | Las etapas individuales fueron verificadas; falta el recorrido continuo y la descarga PDF. |

## 5. Reflexión individual

Durante el desarrollo de PREVERIX aprendí que implementar un sistema con inteligencia artificial no consiste únicamente en conectar un modelo y generar respuestas, sino también en establecer reglas que permitan verificar la información antes de utilizarla.

Una de las principales dificultades fue integrar los diferentes componentes del sistema y adaptar su funcionamiento al alojamiento gratuito InfinityFree. Inicialmente, algunas funcionalidades estaban restringidas, pero mediante la adaptación de las operaciones a PHP y PDO se consiguió habilitar la extracción de afirmaciones, su almacenamiento y la aceptación de planes estratégicos R01.

También comprendí la importancia de proteger las credenciales, realizar pruebas automatizadas y controlar las instrucciones maliciosas que pueden encontrarse dentro de las fuentes de información. Las pruebas realizadas permitieron identificar errores y aplicar correcciones durante el desarrollo.

Considero que uno de los principales logros del proyecto fue conseguir una aplicación pública funcional que utiliza evidencias para orientar decisiones comerciales, manteniendo la supervisión humana y diferenciando los datos reales de los simulados.

Para una futura versión, me gustaría ampliar las pruebas de seguridad y concurrencia, mejorar la cobertura de información e implementar el despliegue completo de MCP y n8n. Esta experiencia me permitió fortalecer mis conocimientos técnicos y comprender la importancia del uso responsable de la inteligencia artificial.
