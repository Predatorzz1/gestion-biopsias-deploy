#!/usr/bin/env bash
set -euo pipefail

export PORT="${PORT:-8080}"

# Sembrado automático e idempotente de la base de datos si AUTO_SEED_DB=true
if [ "${AUTO_SEED_DB:-false}" = "true" ]; then
    echo "[entrypoint] Verificando inicialización de base de datos..."
    php /var/www/html/database/seed.php || echo "[entrypoint] Aviso: no se pudo auto-inicializar la BD (se continuará el arranque)."
fi

exec apache2-foreground
