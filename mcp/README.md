# Servidor MCP PREVERIX

El servidor expone solo dos herramientas de lectura: `buscar_cargos` y `ver_afirmaciones`. Utiliza consultas SQL fijas, parámetros preparados y la cuenta MariaDB `preverix_mcp`; no ejecuta SQL arbitrario, no tiene herramienta de escritura y no usa `root` ni la cuenta PHP.

## Requisitos

- Windows 11 y Python 3.11.
- MariaDB con el rol `preverix_mcp_ro` otorgado a una cuenta dedicada `preverix_mcp`.
- Archivo `.env` local con credenciales MCP. No guardar credenciales en este README ni en Git.

La configuración del servidor exige el nombre de cuenta `preverix_mcp` y que `preverix_mcp_ro` sea el rol activo; si faltan las credenciales o la cuenta no puede autenticarse, la conexión falla sin recurrir a otro usuario. Según el resultado confirmado por el usuario para E5, se ejecutaron ambas herramientas y el INSERT de comprobación fue rechazado por permisos. Esta actualización no consultó de nuevo MariaDB ni certifica el estado actual de la cuenta y sus grants.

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

Recibe un código visible de cargo o persona y devuelve afirmaciones con sus estados, fuente, clasificación, naturaleza simulada y fechas de consulta/dato. No consulta campos de correo o teléfono.

## Seguridad y límites de validación

Los grants definidos para `preverix_mcp_ro` son SELECT por columna y el servidor exige que ese rol esté activo en cada conexión. La provisión administrativa debe evitar grants directos o roles adicionales en la cuenta. El rechazo del INSERT en E5 se registra como resultado confirmado por el usuario, no como una prueba repetida durante esta actualización. No se incluyen contraseñas en este documento. La configuración de herramientas está en `.vscode/mcp.json`; la revisión actual del estado efectivo de la cuenta, el rol y los grants queda pendiente.
