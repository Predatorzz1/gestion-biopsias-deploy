# Sistema de Gestión de Biopsias GES

Aplicación web en **PHP 8.2 + MySQL 8.0** para el registro de pacientes, seguimiento de biopsias con cálculo automático de caducidad **GES (30 días)**, semáforo de alertas preventivas, control de acceso por roles (RBAC), auditoría histórica en JSON mediante triggers y despliegue listo para producción con **Docker**.

[![CI](https://github.com/Predatorzz1/gestion-biopsias-deploy/actions/workflows/ci.yml/badge.svg)](https://github.com/Predatorzz1/gestion-biopsias-deploy/actions/workflows/ci.yml)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL 8.0](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?style=flat-square&logo=docker&logoColor=white)
![Pest PHP](https://img.shields.io/badge/Tests-Pest%20PHP-FF2D20?style=flat-square)
![AdminLTE 3](https://img.shields.io/badge/UI-AdminLTE%203%20%2F%20Bootstrap%204-3C8DBC?style=flat-square)
[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg?style=flat-square)](LICENSE)

> [!NOTE]
> **Datos 100% sintéticos:** Este es un proyecto de portafolio inspirado en el control de oportunidad GES de 30 días en Chile. La base de datos incluida (`database/basededatos.sql`) contiene **500 pacientes y 500 biopsias generadas artificialmente**; no incluye ni procesa datos clínicos reales.

---

## Características principales

- **Dashboard con semáforo GES (4 niveles):** Clasifica automáticamente las biopsias pendientes según días restantes hasta su vencimiento: **Vencida** (`< 0` días), **Peligro** (`0–5` días), **Alerta** (`6–10` días) y **OK** (`> 10` días).
- **Gestión de pacientes:** Registro, edición, búsqueda filtrada y **normalización automática de RUT chileno** (elimina puntos y espacios, normaliza `K` a mayúscula y valida unicidad).
- **Ciclo de vida de biopsias:** Alta, edición, cierre clínico (*Concluida* con fecha de salida) y cálculo automático de `fecha_expiracion` (+30 días) directamente en MySQL mediante triggers.
- **Control de acceso basado en roles (RBAC):**
  - **`JEFE`:** acceso completo, eliminación de registros, administración de usuarios, consulta de auditoría y envío de alertas manuales por correo.
  - **`TEC`:** registro y seguimiento operativo de pacientes y biopsias.
- **Auditoría histórica automática en JSON:** 9 triggers en MySQL registran cada `INSERT`, `UPDATE` y `DELETE` sobre `biopsias`, `pacientes` y `usuarios`, guardando el operador y un comparativo *antes/después* visible desde un modal.
- **Alertas manuales por correo:** Integración opcional con SMTP vía **PHPMailer** para notificar biopsias críticas (exclusivo para el rol `JEFE`).
- **Listo para contenedores y nube:** `Dockerfile` no-root (`www-data`), *seeding* idempotente al arranque, `DocumentRoot` aislado en `public/` y endpoint `/health.php`.

---

## Arquitectura

```mermaid
flowchart LR
    U["Navegador (Desktop / Móvil)"] --> A["Apache (public/ Front Controller)"]
    A --> S["Servicios PHP (src/)"]
    S --> DB[("MySQL 8.0 + 11 Triggers")]
    S -. "Opcional" .-> SMTP["Servidor SMTP (PHPMailer)"]
```

```text
gestion-biopsias-deploy/
├── config/          # Variables de entorno (.env / nube), conexión MySQL y bootstrap
├── database/        # Esquema SQL con triggers y datos sintéticos + seed.php idempotente
├── docker/          # VirtualHost de Apache (DocumentRoot /public) y entrypoint.sh
├── docs/            # Guías de arquitectura y despliegue
├── public/          # Único directorio público (index.php, health.php, alertas, assets)
├── src/             # Servicios de dominio (Auth, Pacientes, Biopsias, Usuarios, Auditoría, Mail)
├── tests/           # Pruebas unitarias (Mockery) e integración con MySQL en Pest PHP
├── views/           # Vistas separadas por módulo, layouts y modales
├── Dockerfile
└── docker-compose.yml
```

Consulta los detalles de capas, flujo PRG, esquema de las 6 tablas y los 11 triggers en [docs/architecture.md](docs/architecture.md).

---

## Stack tecnológico

| Capa | Tecnologías |
| --- | --- |
| Backend | PHP 8.2 (tipado estricto, modular por servicios), Composer, PHPMailer |
| Base de datos | MySQL 8.0 (`InnoDB`, `utf8mb4`), 6 tablas relacionales y 11 triggers |
| Frontend | AdminLTE 3, Bootstrap 4, HTML5, CSS3, JavaScript (ES6) |
| Infraestructura | Docker, Docker Compose, Apache (`www-data` non-root), `/health.php` |
| Testing | Pest PHP 3 + Mockery (unitarias e integración) |

---

## Seguridad

- Contraseñas cifradas con **bcrypt** (`password_hash` / `password_verify` y rehash automático).
- Consultas **100% preparadas** (`mysqli_stmt`) contra SQL Injection.
- Escape de salida HTML/JS con helper `e()` contra XSS.
- Tokens **CSRF** en todos los formularios `POST` y en el envío de alertas manuales.
- Cookies de sesión con `HttpOnly`, `SameSite=Lax` y `Secure`.
- Patrón **Post-Redirect-Get (PRG)** para evitar envíos duplicados al recargar.
- `DocumentRoot` aislado en `public/` y cero secretos en el repositorio.
- Recuadro de credenciales demo en el login **desactivado por defecto** (`APP_SHOW_DEMO_CREDENTIALS=false`).

---

## Inicio rápido con Docker

```bash
git clone https://github.com/Predatorzz1/gestion-biopsias-deploy.git
cd gestion-biopsias-deploy
docker compose up --build
```

- **Aplicación:** `http://localhost:8080`
- **Healthcheck:** `http://localhost:8080/health.php`

**Credenciales de demostración (Docker Compose):**

- **JEFE:** `admin` / `admin`
- **TEC:** `medico` / `medico`

Puedes personalizarlas definiendo `SEED_ADMIN_USER`, `SEED_ADMIN_PASS`, `SEED_MEDICO_USER` y `SEED_MEDICO_PASS`. Para desplegar en **Railway / Render** o ejecutar sin Docker, revisa [docs/deployment.md](docs/deployment.md).

---

## Pruebas automatizadas

La suite en **Pest PHP** incluye:
- **Pruebas unitarias (`tests/Unit/`):** validación de control de roles (RBAC), manejo controlado de errores con Mockery, clasificación del semáforo GES y normalización de RUT.
- **Pruebas de integración (`tests/Feature/`):** persistencia de pacientes, rechazo de RUT duplicados y registro automático de auditoría mediante triggers en MySQL.

```bash
composer install
composer test
```

Para ejecutar solo las pruebas unitarias (sin requerir una instancia MySQL activa):

```bash
./vendor/bin/pest tests/Unit
```

---

## Variables de entorno

Copia [.env.example](.env.example) como `.env` para configuración local o define las variables en tu plataforma de despliegue. Se admiten tanto URLs gestionadas (`MYSQL_URL`, `DATABASE_URL`, `JAWSDB_URL`) como variables individuales (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`). El listado completo está documentado en [docs/deployment.md](docs/deployment.md#variables-de-entorno).

---

## Licencia

Distribuido bajo la licencia MIT. Consulta [LICENSE](LICENSE) para más detalles.
