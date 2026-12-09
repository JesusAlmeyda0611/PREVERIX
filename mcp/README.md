# Servidor MCP PREVERIX

El servidor expone cuatro herramientas de lectura: `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`. Utiliza consultas SQL fijas, parámetros preparados y la misma cuenta MariaDB `preverix_mcp`; no ejecuta SQL arbitrario, no tiene herramienta de escritura y no usa `root` ni la cuenta PHP.

## Requisitos

- Windows 11 y Python 3.11.
- MariaDB con el rol `preverix_mcp_ro` otorgado a una cuenta dedicada `preverix_mcp`.
- Archivo `.env` local con credenciales MCP. No guardar credenciales en este README ni en Git.

La configuración del servidor exige el nombre de cuenta `preverix_mcp` y que `preverix_mcp_ro` sea el rol activo; si faltan las credenciales o la cuenta no puede autenticarse, la conexión falla sin recurrir a otro usuario. El rol solo recibe privilegios SELECT por columna. E5 confirmó el rechazo de INSERT; en esta actualización se verificó que el rol `preverix_mcp_ro` está activo y que la cuenta no tiene privilegios directos de escritura.

## Preparar el entorno

Desde la raíz del repositorio, en PowerShell:

```powershell
py -3.11 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r .\mcp\requirements.txt
```

La dependencia `mcp` se mantiene en la línea 1.x, que contiene `mcp.server.fastmcp`; la API 2.x instalada globalmente en el entorno inspeccionado no proporciona ese módulo.

En `.env` local configura las variables `PREVERIX_MCP_DB_HOST`, `PREVERIX_MCP_DB_PORT`, `PREVERIX_MCP_DB_NAME`, `PREVERIX_MCP_DB_USER` y `PREVERIX_MCP_DB_PASSWORD`. El nombre de usuario debe ser exactamente `preverix_mcp`. La plantilla versionada está en `.env.example`.

## Configuración de Visual Studio Code

`.vscode/mcp.json` apunta al intérprete aislado `.venv\Scripts\python.exe` y ejecuta `mcp\server.py` con transporte estándar de entrada/salida. Abre el workspace en Visual Studio Code y habilita el servidor `preverix` desde la interfaz MCP de la extensión.

## Herramientas autorizadas

### `buscar_cargos`

Recibe `familia`, `nivel` y `solo_sin_titular`. Devuelve cargos con título original, traducción, estados de evidencia/vigencia cuando están disponibles y si existe un vínculo registrado. El filtro «sin titular» se interpreta conservadoramente como ausencia de vínculo registrado, dado que el rol solo tiene permiso de lectura sobre `cargo_id` y `persona_id` de `vinculos`.

### `ver_afirmaciones`

Acepta exactamente uno de estos filtros: `codigo` para un cargo o persona, `expediente_id` para las afirmaciones del expediente y las afirmaciones de su organización sin expediente, u `organizacion_id` para las afirmaciones de toda la organización. Los dos últimos filtros incluyen afirmaciones aunque no tengan cargo ni persona asociados. Devuelve estados, fuente, enlace o documento, clasificación, naturaleza REAL/DEMO y fechas de consulta/dato. En el filtro por expediente no mezcla afirmaciones ligadas a otros expedientes de la misma organización. No consulta campos de correo o teléfono.

### `ver_vacios`

Recibe un `expediente_id` obligatorio y devuelve las nueve celdas, aplicabilidad, estado de cobertura, conteos, motivos y tareas correctivas. La clasificación y las tareas reproducen el auditor determinista PHP; las afirmaciones históricas se excluyen y los vínculos de naturaleza incompatible detienen el resultado. La consulta opera exclusivamente sobre el expediente elegido: `1` es REAL y `2` es DEMO. No usa la vista sintética A2 ni la trata como afirmaciones persistidas.

### `ver_expediente`

Recibe un `expediente_id` obligatorio y devuelve cliente, oferta, ruta, objetivo y la naturaleza REAL/DEMO. `acciones_r01` contiene únicamente filas persistidas de `acciones`, con su descripción y estado. Antes de aceptar un plan, devuelve las acciones base persistidas del seed; después de una aceptación humana, devuelve solo las acciones del plan R01 más reciente de ese expediente. No se generan tareas ni estados. En el seed, REAL #1 tiene seis acciones base y DEMO #2 no tiene acciones.

## Permisos para las herramientas nuevas

En una instalación nueva, `schema.sql` concede únicamente SELECT de las columnas usadas. Para una base existente, verifica cuáles migraciones ya se aplicaron y ejecuta solo las pendientes: `database/migracion_dia5_mcp_tools.sql` habilita las nuevas herramientas del auditor y la ficha, mientras `database/migracion_dia5_r01.sql` habilita la lectura de acciones de planes aceptados. Son migraciones de esquema/permisos; no deben aplicarse sobre una instalación nueva ni reintentarse a ciegas. La migración MCP agrega solo SELECT a `preverix_mcp_ro`; la migración R01 agrega las columnas SELECT mínimas de acciones y planes. Ninguna concede escritura al MCP. Después, recarga el servidor `preverix` en VS Code.

Las pruebas automatizadas se ejecutan desde la raíz con el entorno del proyecto:

```powershell
.\.venv\Scripts\python.exe -m unittest discover -s .\tests\python -p "test_*.py"
```

Incluyen una comparación automatizada de estados y consultas correctivas contra `AuditorVacios.php`, casos de aislamiento REAL/DEMO, comprobaciones estáticas de que los grants del rol siguen siendo solo SELECT y una verificación de que `ver_expediente` selecciona las acciones del plan aceptado más reciente.

## Seguridad y límites de validación

El servidor exige que el rol `preverix_mcp_ro` esté activo en cada conexión. La provisión administrativa debe evitar grants directos o roles adicionales en la cuenta. El rechazo del INSERT en E5 se conserva como antecedente; en esta actualización no se ejecutó ninguna escritura de prueba. No se incluyen contraseñas en este documento. La configuración de herramientas está en `.vscode/mcp.json`.
