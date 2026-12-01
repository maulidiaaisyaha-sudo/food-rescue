#!/usr/bin/env bash

set -euo pipefail
cd "$(dirname "$0")/.."

PG_BIN="${PG_BIN:-/c/Program Files/PostgreSQL/18/bin}"
OUT="sql/supabase_import.sql"
TMP="$(mktemp)"
trap 'rm -f "$TMP"' EXIT

[ -f .env ] || { echo "File .env tidak ditemukan. Salin .env.example menjadi .env lalu isi." >&2; exit 1; }
baca_env() { sed -n "s/^$1=//p" .env | tail -n1 | sed -e 's/^["'\'']//' -e 's/["'\'']$//'; }
export PGHOST="$(baca_env DB_HOST)" PGPORT="$(baca_env DB_PORT)" PGDATABASE="$(baca_env DB_NAME)"
export PGUSER="$(baca_env DB_USER)" PGPASSWORD="$(baca_env DB_PASSWORD)"

echo "Mengekspor $PGDATABASE dari $PGHOST ..."
"$PG_BIN/pg_dump" --schema=public --no-owner --inserts -f "$TMP"

{
cat <<'SQL'

DO $$
DECLARE r TEXT;
BEGIN
  FOREACH r IN ARRAY ARRAY['role_admin', 'role_mitra', 'role_pembeli', 'role_lembaga'] LOOP
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
      EXECUTE format('CREATE ROLE %I NOLOGIN', r);
    END IF;
  END LOOP;
END $$;

SQL
sed -e '/^\\restrict/d' -e '/^\\unrestrict/d' \
    -e '/^SET transaction_timeout/d' \
    -e 's/^CREATE SCHEMA public;/CREATE SCHEMA IF NOT EXISTS public;/' \
    -e '/^COMMENT ON SCHEMA public IS/d' \
    "$TMP"
cat <<'SQL'

DO $$
DECLARE r TEXT;
BEGIN
  FOREACH r IN ARRAY ARRAY['anon', 'authenticated'] LOOP
    IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = r) THEN
      EXECUTE format('REVOKE ALL ON ALL TABLES IN SCHEMA public FROM %I', r);
      EXECUTE format('REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM %I', r);
      EXECUTE format('REVOKE ALL ON ALL ROUTINES IN SCHEMA public FROM %I', r);
    END IF;
  END LOOP;
END $$;
SQL
} > "$OUT"

echo "Selesai: $OUT ($(wc -l < "$OUT") baris)"
grep -c '^INSERT INTO' "$OUT" | sed 's/^/Baris data: /'
