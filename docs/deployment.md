# Guía de Despliegue

Este documento describe cómo levantar el **Sistema de Gestión de Biopsias GES** en entorno local con Docker Compose, en plataformas en la nube compatibles con contenedores (Railway / Render) y en un servidor PHP/MySQL tradicional.

---

## Opción 1: Docker Compose (recomendado para demo local)

Levanta la aplicación (`php:8.2-apache`, ejecutada como usuario no-root `www-data`) junto con una instancia de **MySQL 8.0** e inicializa automáticamente el esquema, los triggers y los datos sintéticos de demostración.

### Requisitos
- [Docker](https://docs.docker.com/get-docker/) y Docker Compose v2.

### Pasos

```bash
git clone https://github.com/Predatorzz1/gestion-biopsias-deploy.git
cd gestion-biopsias-deploy
docker compose up --build
```

Una vez que el healthcheck de MySQL esté en estado `healthy`, el contenedor web ejecuta `database/seed.php` de forma idempotente (no sobrescribe datos si la tabla `usuarios` ya existe) e inicia Apache.

- **Aplicación web:** `http://localhost:8080`
- **Healthcheck:** `http://localhost:8080/health.php` (responde HTTP `200` con `{"status":"ok","database":"connected",...}`)
- **MySQL expuesto localmente:** puerto `3307` (`hospitaltalca`, usuario `hospital_user`)

### Credenciales de demostración

Por defecto, `docker-compose.yml` configura las siguientes cuentas para facilitar la prueba inmediata:

| Rol | Usuario | Contraseña | Permisos principales |
| --- | --- | --- | --- |
| `JEFE` | `admin` | `admin` | Acceso total, gestión de usuarios, auditoría, eliminación y alertas SMTP |
| `TEC` | `medico` | `medico` | Registro y seguimiento de pacientes y biopsias |

Para sobrescribir estas credenciales al levantar Docker, exporta las variables antes de ejecutar Compose:

```bash
SEED_ADMIN_USER=jefe_demo SEED_ADMIN_PASS=TuClaveSegura1 \
SEED_MEDICO_USER=tec_demo SEED_MEDICO_PASS=TuClaveSegura2 \
docker compose up --build
```

> **Nota:** `database/seed.php` solo inserta los usuarios iniciales cuando la tabla `usuarios` está vacía. Si cambiaste las variables después del primer arranque, reinicia el volumen de la base de datos:
>
> ```bash
> docker compose down -v
> docker compose up --build
> ```

---

## Opción 2: Despliegue en la nube (Railway / Render)

El repositorio incluye un `Dockerfile` listo para producción que expone únicamente el directorio `public/`, instala dependencias con `composer install --no-dev` y respeta la variable `PORT` asignada por la plataforma.

### Pasos generales (Railway)

1. Crea un nuevo proyecto en [Railway](https://railway.com) desde tu repositorio de GitHub (`Dockerfile` detectado automáticamente).
2. En el mismo proyecto agrega un servicio de base de datos **MySQL 8.0**.
3. En la pestaña **Variables** del servicio web, configura las variables de la tabla siguiente (por ejemplo `MYSQL_URL = ${{MySQL.MYSQL_URL}}` y `AUTO_SEED_DB = true`).
4. Genera un dominio público HTTPS en **Settings → Networking → Generate Domain**.
5. Verifica el despliegue abriendo `https://<tu-dominio>/health.php` y luego `https://<tu-dominio>/`.

En **Render**, el flujo es equivalente: crea un **Web Service** con runtime *Docker* conectado al repositorio, aprovisiona un MySQL 8.0 externo o administrado y asigna `DATABASE_URL` o `MYSQL_URL` junto con el resto de las variables.

### Variables de entorno

La aplicación detecta automáticamente `MYSQL_URL`, `DATABASE_URL`, `JAWSDB_URL` o las variables individuales (`DB_*` / `MYSQL*`).

| Variable | Obligatoria | Descripción | Valor recomendado en producción |
| --- | :---: | --- | --- |
| `MYSQL_URL` | Sí* | URL de conexión MySQL (`mysql://user:pass@host:port/db`) | Inyectada por la plataforma |
| `DB_HOST` / `DB_PORT` / `DB_USER` / `DB_PASS` / `DB_NAME` | Sí* | Alternativa a `MYSQL_URL` (también acepta `MYSQLHOST`, etc.) | Credenciales de tu MySQL |
| `DB_SSL` | No | Activa conexión SSL hacia MySQL (`true`/`false`) | Según proveedor |
| `AUTO_SEED_DB` | No | Ejecuta `database/seed.php` al arrancar el contenedor | `true` (primer arranque) |
| `APP_ENV` | No | Entorno de ejecución (`development` \| `production`) | `production` |
| `APP_DEBUG` | No | Controla la visualización de errores PHP (`true`/`false`) | `false` |
| `APP_TIMEZONE` | No | Zona horaria de PHP y sincronización de sesión MySQL | `America/Santiago` |
| `APP_SHOW_DEMO_CREDENTIALS` | No | Muestra el recuadro de credenciales en el login | `false` (o `true` solo en demos) |
| `SEED_ADMIN_USER` | No | Usuario inicial con rol `JEFE` | `admin` |
| `SEED_ADMIN_PASS` | No | Contraseña inicial `JEFE` (si se omite, se genera una aleatoria en logs) | Clave segura o demo controlada |
| `SEED_MEDICO_USER` | No | Usuario inicial con rol `TEC` | `medico` |
| `SEED_MEDICO_PASS` | No | Contraseña inicial `TEC` (si se omite, se genera una aleatoria en logs) | Clave segura o demo controlada |
| `SMTP_HOST` | No | Servidor SMTP para alertas manuales (PHPMailer) | `smtp.gmail.com` |
| `SMTP_PORT` | No | Puerto SMTP | `587` |
| `SMTP_SECURE` | No | Cifrado SMTP (`tls` \| `ssl`) | `tls` |
| `SMTP_USER` | No | Usuario de autenticación SMTP | Cuenta dedicada |
| `SMTP_PASS` | No | Contraseña o *App Password* del proveedor SMTP | Secreto en el panel |
| `SMTP_FROM_EMAIL` | No | Dirección remitente | Cuenta dedicada |
| `SMTP_FROM_NAME` | No | Nombre remitente visible | `Sistema de Biopsias - Hospital Talca` |
| `ALERT_TO_EMAIL` | No | Destinatario de las alertas urgentes manuales | Correo operativo |

\* Se requiere `MYSQL_URL` (o `DATABASE_URL` / `JAWSDB_URL`) **o** el conjunto de variables individuales `DB_*`.

> **Importante:** Nunca subas credenciales SMTP ni archivos `.env` al repositorio. Si las variables `SMTP_*` se dejan vacías, la aplicación opera con normalidad sin enviar correos reales.

### Verificación posterior al despliegue

1. Consulta `GET /health.php` y confirma código HTTP `200` y `"database": "connected"`.
2. Revisa los logs de arranque si no definiste `SEED_ADMIN_PASS` o `SEED_MEDICO_PASS`: `seed.php` imprime una sola vez las contraseñas temporales generadas.
3. Inicia sesión y valida los flujos principales (dashboard GES, pacientes, biopsias y auditoría).

---

## Opción 3: Entorno local sin Docker

### Requisitos
- PHP `>= 8.1` con extensiones `mysqli`, `pdo_mysql` y `mbstring`.
- MySQL `8.0` (o MariaDB `10.4+` compatible con triggers JSON).
- Apache con `mod_rewrite` y `mod_headers` habilitados.
- [Composer](https://getcomposer.org/).

### Pasos

1. **Clonar e instalar dependencias:**
   ```bash
   git clone https://github.com/Predatorzz1/gestion-biopsias-deploy.git
   cd gestion-biopsias-deploy
   composer install
   ```

2. **Configurar variables de entorno:**
   ```bash
   cp .env.example .env
   ```
   Edita `.env` con las credenciales de tu base de datos local (`DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`) y, opcionalmente, define `SEED_ADMIN_PASS` y `SEED_MEDICO_PASS`.

3. **Configurar Apache:**
   Apunta el `DocumentRoot` del VirtualHost directamente al directorio `public/` del repositorio (por seguridad, `config/`, `src/`, `views/` y `database/` no deben quedar expuestos por HTTP).

4. **Crear la base de datos e inicializar tablas, triggers y usuarios:**
   ```sql
   CREATE DATABASE hospitaltalca CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```
   ```bash
   php database/seed.php
   ```
   El script crea las 6 tablas, los 11 triggers, los 500 registros sintéticos de pacientes y biopsias y las cuentas iniciales (`JEFE` y `TEC`).

5. **Ejecutar pruebas automatizadas:**
   ```bash
   composer test
   ```
