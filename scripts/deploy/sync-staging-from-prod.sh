#!/bin/bash
# Sincroniza la base de datos y los archivos subidos de STAGING desde PRODUCCIÓN,
# de forma segura y sin afectar nada de producción.
#
# Qué garantiza este script:
#   - Producción es 100% SOLO LECTURA (pg_dump snapshot MVCC + rsync de origen).
#   - NO reinicia ni toca servicios ni archivos de producción.
#   - Respalda salones_staging y valida el dump de salones ANTES de borrar salones_staging.
#   - Sanitiza salones_staging justo después del restore:
#       * Desactiva WhatsApp (staging comparte EVOLUTION_API_URL y corre schedule:run).
#       * Limpia colas, sesiones y tokens.
#       * Vacía tablas clínicas cifradas y PII bancaria/SSN cifrada con APP_KEY de prod.
#       * Excluye private/clinical/ del rsync de storage/app.
#   - Corre artisan como www-data (nunca como root).
#
# Uso: /usr/local/bin/sync-staging-from-prod.sh
set -Eeuo pipefail
umask 077

trap 'echo "!!! sync-staging-from-prod se detuvo en la línea $LINENO" >&2' ERR

if [ "$(id -u)" != "0" ]; then
    echo "Este script debe ejecutarse como root." >&2
    exit 1
fi

exec 9>/var/lock/sync-staging-from-prod.lock
if ! flock -n 9; then
    echo "Ya hay una sincronización en curso. Espera a que termine." >&2
    exit 1
fi

PROD_DB="salones"
STG_DB="salones_staging"
PROD_DIR="/var/www/vue-salones-laravel/backend"
STG_DIR="/var/www/luma-staging/backend"
PROD_URL="https://lumasystem.online"
STG_URL="https://staging.lumasystem.online"
BACKUP_DIR="/var/backups/postgres"
WEB_USER="www-data"
WEB_GROUP="www-data"
STG_SERVICES="luma-staging-horizon luma-staging-reverb"
PROD_SERVICES="luma-horizon luma-reverb"

# Guardrail absoluto: nunca permitir tocar la base de producción.
if [ "$STG_DB" != "salones_staging" ] || [ "$STG_DB" = "$PROD_DB" ]; then
    echo "ERROR DE SEGURIDAD: STG_DB inválido ($STG_DB)." >&2
    exit 1
fi

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
TMP_DUMP=$(mktemp /tmp/salones_sync_XXXXXX.dump)
STG_STOPPED=0

as_web() { runuser -u "$WEB_USER" -- "$@"; }

fix_stg_permissions() {
    chown -R "$WEB_USER:$WEB_GROUP" "$STG_DIR/storage" "$STG_DIR/bootstrap/cache"
    chmod -R ug+rwX "$STG_DIR/storage" "$STG_DIR/bootstrap/cache"
}

cleanup() {
    rm -f "$TMP_DUMP"
    if [ "$STG_STOPPED" = "1" ]; then
        echo ">>> Restaurando servicios de staging tras interrupción..." >&2
        # shellcheck disable=SC2086
        systemctl start $STG_SERVICES || true
    fi
}
trap cleanup EXIT

echo ">>> 1/7 Respaldo previo de $STG_DB..."
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
STG_BACKUP="$BACKUP_DIR/${STG_DB}_pre_sync_${TIMESTAMP}.dump"
sudo -u postgres pg_dump -Fc "$STG_DB" > "$STG_BACKUP"
[ -s "$STG_BACKUP" ] || { echo "ERROR: respaldo previo de $STG_DB quedó vacío." >&2; exit 1; }
echo "    OK: $STG_BACKUP ($(du -h "$STG_BACKUP" | cut -f1))"

echo ">>> 2/7 Dump fresco de $PROD_DB (solo lectura, sin bloqueos)..."
sudo -u postgres pg_dump -Fc "$PROD_DB" > "$TMP_DUMP"
[ -s "$TMP_DUMP" ] || { echo "ERROR: dump de $PROD_DB quedó vacío." >&2; exit 1; }
pg_restore -l "$TMP_DUMP" >/dev/null
echo "    OK: dump validado ($(du -h "$TMP_DUMP" | cut -f1))"

echo ">>> 3/7 Deteniendo servicios de staging (producción no se toca)..."
# shellcheck disable=SC2086
systemctl stop $STG_SERVICES
STG_STOPPED=1

echo ">>> 4/7 Recreando $STG_DB y restaurando snapshot de $PROD_DB..."
sudo -u postgres psql -v ON_ERROR_STOP=1 -c "DROP DATABASE IF EXISTS $STG_DB WITH (FORCE);"
sudo -u postgres psql -v ON_ERROR_STOP=1 -c "CREATE DATABASE $STG_DB OWNER postgres;"
# La redirección la hace root porque el temporal es 600 root.
sudo -u postgres pg_restore -d "$STG_DB" --no-owner < "$TMP_DUMP"

echo ">>> 5/7 Sanitizando $STG_DB (WhatsApp, colas, sesiones, datos cifrados)..."
sudo -u postgres psql -d "$STG_DB" -v ON_ERROR_STOP=1 <<'SQL'
DO $$
DECLARE
    tbl text;
    col text;
    trunc_tables text[] := ARRAY[
        'whatsapp_instances',
        'jobs',
        'failed_jobs',
        'job_batches',
        'sessions',
        'personal_access_tokens',
        'clinical_attachments',
        'clinical_diagrams',
        'clinical_intakes',
        'clinical_session_notes',
        'clinical_treatment_plans',
        'clinical_access_logs'
    ];
    pii_cols text[] := ARRAY[
        'bank_routing_number',
        'bank_account_number',
        'payroll_card_number',
        'ssn'
    ];
BEGIN
    FOREACH tbl IN ARRAY trunc_tables LOOP
        IF to_regclass('public.' || tbl) IS NOT NULL THEN
            EXECUTE format('TRUNCATE TABLE public.%I CASCADE', tbl);
            RAISE NOTICE 'TRUNCATED: %', tbl;
        END IF;
    END LOOP;

    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'businesses' AND column_name = 'whatsapp_enabled'
    ) THEN
        UPDATE public.businesses SET whatsapp_enabled = false;
    END IF;
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'businesses' AND column_name = 'whatsapp_base_url'
    ) THEN
        UPDATE public.businesses SET whatsapp_base_url = NULL;
    END IF;
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = 'public' AND table_name = 'businesses' AND column_name = 'whatsapp_api_key'
    ) THEN
        UPDATE public.businesses SET whatsapp_api_key = NULL;
    END IF;

    FOREACH col IN ARRAY pii_cols LOOP
        IF EXISTS (
            SELECT 1 FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = 'profiles' AND column_name = col
        ) THEN
            EXECUTE format('UPDATE public.profiles SET %I = NULL', col);
            RAISE NOTICE 'CLEARED profiles.%', col;
        END IF;
    END LOOP;
END $$;
SQL

echo ">>> 6/7 Sincronizando storage/app (excluyendo private/clinical/) y corriendo migraciones de staging..."
rsync -a --delete --exclude='private/clinical/' "$PROD_DIR/storage/app/" "$STG_DIR/storage/app/"
fix_stg_permissions

cd "$STG_DIR"
as_web php artisan migrate --force
as_web php artisan optimize:clear
as_web php artisan config:cache
as_web php artisan route:cache
as_web php artisan event:cache
fix_stg_permissions

echo ">>> 7/7 Iniciando servicios de staging y verificando..."
# shellcheck disable=SC2086
systemctl start $STG_SERVICES
STG_STOPPED=0
sleep 3

echo "--- Comparativa de filas ($STG_DB vs $PROD_DB) ---"
printf "%-14s %12s %12s\n" "tabla" "staging" "produccion"
for t in businesses profiles clients appointments transactions; do
    s=$(sudo -u postgres psql -At -d "$STG_DB" -c "SELECT count(*) FROM $t;")
    p=$(sudo -u postgres psql -At -d "$PROD_DB" -c "SELECT count(*) FROM $t;")
    printf "%-14s %12s %12s\n" "$t" "$s" "$p"
done

echo "--- Verificación de sanitización en $STG_DB ---"
wa_inst=$(sudo -u postgres psql -At -d "$STG_DB" -c "SELECT count(*) FROM whatsapp_instances;")
wa_biz=$(sudo -u postgres psql -At -d "$STG_DB" -c "SELECT count(*) FROM businesses WHERE whatsapp_enabled = true;")
echo "whatsapp_instances=$wa_inst (esperado 0) | businesses.whatsapp_enabled=true: $wa_biz (esperado 0)"

FAILED=0
[ "$wa_inst" = "0" ] || FAILED=1
[ "$wa_biz" = "0" ] || FAILED=1

echo "--- Chequeos HTTP ---"
for url in "$STG_URL" "$PROD_URL"; do
    st=$(curl -s -o /dev/null -w "%{http_code}" "$url" || true)
    lg=$(curl -s -o /dev/null -w "%{http_code}" -X POST "$url/api/auth/login" \
        -H "Content-Type: application/json" -H "Accept: application/json" -d '{}' || true)
    echo "$url -> GET=$st (esperado 200) | POST /api/auth/login=$lg (esperado 422)"
    [ "$st" = "200" ] || FAILED=1
    [ "$lg" = "422" ] || FAILED=1
done

echo "--- Servicios ---"
for svc in $STG_SERVICES $PROD_SERVICES; do
    state=$(systemctl is-active "$svc" || true)
    echo "$svc: $state"
    [ "$state" = "active" ] || FAILED=1
done

if [ "$FAILED" != "0" ]; then
    echo "!!! La sincronización terminó con advertencias/errores. Revisa la salida anterior." >&2
    exit 1
fi

echo ">>> Sincronización de staging completada con éxito (producción intacta)."
