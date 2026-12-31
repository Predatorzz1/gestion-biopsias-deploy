# Arquitectura del Sistema

Este documento resume la estructura interna, el flujo de peticiones, el modelo de datos con triggers MySQL y las medidas de seguridad implementadas en el **Sistema de Gestión de Biopsias GES**.

---

## 1. Organización por capas

La aplicación sigue una arquitectura web en capas bajo el patrón **Front Controller**:

| Directorio | Responsabilidad |
| --- | --- |
| `public/` | Único directorio expuesto por Apache (`DocumentRoot`). Contiene `index.php` (Front Controller), `enviar_alerta_manual.php`, `health.php`, `.htaccess` y recursos estáticos (`assets/css`, `assets/js`). |
| `config/` | Carga de variables de entorno sin dependencias externas (`env.php`), conexión MySQLi con sincronización de zona horaria (`database.php`) y bootstrap de sesión y errores (`bootstrap.php`). |
| `src/` | Capa de servicios de dominio con tipado estricto (`App\*Service`), helpers de seguridad/UI (`Helpers.php`) y fachada de compatibilidad para acciones POST (`logica_biopsias.php`). |
| `views/` | Plantillas PHP de presentación separadas en `auth/`, `layout/`, `modals/` y una vista por módulo (`dashboard.php`, `gestion.php`, `pacientes.php`, `usuarios.php`, `auditoria.php`). |
| `database/` | Esquema relacional, datos sintéticos y triggers (`basededatos.sql`), más script CLI idempotente de inicialización (`seed.php`). |
| `docker/` | VirtualHost de Apache (`000-default.conf`) y script de arranque (`entrypoint.sh`) que ejecuta el *seeding* opcional antes de iniciar Apache. |
| `tests/` | Suite Pest PHP dividida en pruebas unitarias con Mockery (`tests/Unit/`) y pruebas de integración contra MySQL (`tests/Feature/`). |

### Servicios de negocio (`src/`)

- **`AuthService`:** Validación de credenciales con `password_verify` (bcrypt), migración transparente/rehash automático cuando corresponde y verificación de sesiones.
- **`PacienteService`:** CRUD de pacientes, normalización de RUT chileno (sin puntos, guion y dígito verificador en mayúscula), validación de unicidad y listado para selectores/búsquedas.
- **`BiopsiaService`:** CRUD de biopsias, cierre de ciclo clínico (*Concluida* con fecha de salida), métricas del dashboard y clasificación del semáforo preventivo GES de 4 niveles (`VENCIDA`, `PELIGRO`, `ALERTA`, `OK`).
- **`UsuarioService`:** Gestión de cuentas y roles (`JEFE` / `TEC`) con hash seguro de contraseñas.
- **`AuditoriaService`:** Consulta de registros históricos con snapshots JSON *antes/después*.
- **`AlertaMailService`:** Envío manual de correos de alerta urgente mediante PHPMailer y credenciales SMTP tomadas exclusivamente desde variables de entorno.

---

## 2. Flujo de peticiones, PRG y RBAC

1. **Punto de entrada único (`public/index.php`):**
   - Carga `config/bootstrap.php`, configura zona horaria e inicia la sesión segura.
   - Si no existe sesión activa, renderiza `views/auth/login.php` y gestiona el inicio de sesión (`POST`).
   - Sincroniza el operador actual con variables de sesión de MySQL (`@id_usuario_app`, `@usuario_app`) para que los triggers de auditoría identifiquen al autor de cada operación.
2. **Lista blanca de vistas y control de acceso basado en roles (RBAC):**
   - Vistas permitidas: `dashboard`, `gestion`, `pacientes`, `usuarios`, `auditoria`.
   - **`TEC`:** acceso a `dashboard`, `gestion` y `pacientes` (sin eliminación ni alertas manuales).
   - **`JEFE`:** acceso completo, incluyendo `usuarios`, `auditoria`, eliminación de registros y envío de alertas en `public/enviar_alerta_manual.php`.
3. **Post-Redirect-Get (PRG) y CSRF:**
   - Toda mutación `POST` valida `csrf_token` mediante `verifyCsrfToken()`.
   - Tras ejecutar la acción en `procesarAcciones($conn)`, el mensaje de resultado se guarda en sesión (*flash message*) y se redirige con `Location: index.php?view=<vista>`, evitando reenvíos duplicados al recargar el navegador.
4. **Healthcheck:**
   - `public/health.php` ejecuta `SELECT 1` sobre MySQL y devuelve HTTP `200` (`status: ok`) o HTTP `503` (`status: error`) en JSON.

---

## 3. Base de datos y triggers MySQL

El esquema (`database/basededatos.sql`, motor `InnoDB`, `utf8mb4`) está compuesto por **6 tablas** y **11 triggers**:

### Tablas

| Tabla | Descripción |
| --- | --- |
| `usuarios` | Cuentas del sistema (`username`, `password` bcrypt, `rol`: `JEFE` \| `TEC`). |
| `pacientes` | Padrón de pacientes con índice único sobre `rut` y campo `prevision`. |
| `biopsias` | Exámenes asociados a un paciente, con `organo`, `fecha_ingreso`, `fecha_expiracion`, `estado` y `fecha_salida`. |
| `auditoria_biopsias` | Bitácora histórica de cambios (`INSERT`, `UPDATE`, `DELETE`) con estado y detalle JSON *antes/después*. |
| `auditoria_pacientes` | Bitácora histórica de cambios sobre `pacientes` con snapshots JSON. |
| `auditoria_usuarios` | Bitácora histórica de cambios sobre `usuarios` con snapshots JSON (sin exponer contraseñas). |

### Triggers (11 en total)

**Cálculo automático de plazo GES (+30 días) — 2 triggers:**
- `calcular_expiracion_biopsia` (`BEFORE INSERT ON biopsias`)
- `calcular_expiracion_biopsia_actualizacion` (`BEFORE UPDATE ON biopsias`)

**Auditoría automática JSON — 9 triggers:**
- `trg_biopsias_insert`, `trg_biopsias_update`, `trg_biopsias_delete`
- `trg_pacientes_insert`, `trg_pacientes_update`, `trg_pacientes_delete`
- `trg_usuarios_insert`, `trg_usuarios_update`, `trg_usuarios_delete`

Todos los triggers están escritos sin cláusulas `DEFINER`, lo que garantiza portabilidad en instancias MySQL administradas en la nube.

---

## 4. Seguridad implementada

- **Contraseñas:** Hash `bcrypt` con `password_hash` / `password_verify` y rehash automático mediante `password_needs_rehash`.
- **Inyección SQL:** Consultas 100% preparadas (`mysqli_stmt::bind_param`) y nombres de tabla en minúsculas para compatibilidad Linux.
- **XSS:** Escape contextual de salida HTML/JS mediante el helper `e()`.
- **CSRF:** Tokens aleatorios (`random_bytes(32)`) validados con comparación segura en todos los formularios `POST` y en el endpoint de alertas manuales.
- **Sesiones:** Cookies configuradas en `startSecureSession()` con `HttpOnly`, `SameSite=Lax` y `Secure`.
- **Credenciales por entorno:** Cero contraseñas SMTP o hashes de usuario en el código fuente; `seed.php` lee `SEED_ADMIN_PASS` / `SEED_MEDICO_PASS` o genera claves temporales aleatorias. El recuadro de credenciales demo en el login permanece desactivado por defecto (`APP_SHOW_DEMO_CREDENTIALS=false`).
- **Aislamiento web y de contenedores:** `DocumentRoot` restringido a `public/` (bloqueando acceso directo a `config/`, `src/`, `views/`, `database/` y `.env`), listado de directorios deshabilitado (`Options -Indexes`) y ejecución de Apache en Docker bajo el usuario no-root `www-data`.
- **Manejo controlado de errores:** `display_errors` desactivado cuando `APP_DEBUG=false`, mostrando mensajes amigables al usuario sin exponer trazas ni detalles internos de MySQL.
