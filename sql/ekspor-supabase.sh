#!/usr/bin/env bash
# Ekspor database lokal food_rescue_platform menjadi satu file SQL yang siap diimpor ke Supabase.
#
# Cara pakai (Git Bash, dari folder proyek):
#     bash sql/ekspor-supabase.sh
# Hasil: sql/supabase_import.sql  (berisi data pengguna -> TIDAK di-upload ke GitHub, lihat .gitignore)
#
# Kredensial database lokal diambil dari file .env (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD).
# Lokasi pg_dump bisa diganti dengan variabel PG_BIN bila PostgreSQL terpasang di folder lain.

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
# --no-owner      : objek akan dimiliki user Supabase yang mengimpor
# --inserts       : data ditulis sebagai INSERT (bukan COPY) agar bisa ditempel di Supabase SQL Editor
# hak akses (GRANT) ke role_admin/mitra/pembeli/lembaga tetap ikut, sesuai Major User Views Laporan 3
"$PG_BIN/pg_dump" --schema=public --no-owner --inserts -f "$TMP"

{
cat <<'SQL'
-- =====================================================================
-- Food Rescue Platform - impor ke Supabase
-- Dibuat otomatis oleh sql/ekspor-supabase.sh. Jalankan SEKALI pada project Supabase yang masih kosong.
-- =====================================================================

-- Role sesuai Major User Views (Laporan 3). NOLOGIN: hanya wadah hak akses.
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
# Bersihkan perintah yang tidak cocok untuk Supabase:
# - \restrict / \unrestrict : perintah khusus psql 18, ditolak SQL Editor
# - SET transaction_timeout : hanya ada di PostgreSQL 17+
# - CREATE SCHEMA public    : schema public sudah ada di Supabase
# - COMMENT ON SCHEMA public: butuh hak pemilik schema, tidak dimiliki user Supabase
sed -e '/^\\restrict/d' -e '/^\\unrestrict/d' \
    -e '/^SET transaction_timeout/d' \
    -e 's/^CREATE SCHEMA public;/CREATE SCHEMA IF NOT EXISTS public;/' \
    -e '/^COMMENT ON SCHEMA public IS/d' \
    "$TMP"
cat <<'SQL'

-- =====================================================================
-- Pengamanan khusus Supabase
-- Supabase otomatis membuka tabel di schema public lewat Data API (role anon & authenticated,
-- kuncinya tertera publik di dashboard). Aplikasi ini TIDAK memakai Data API, melainkan koneksi
-- PostgreSQL langsung sebagai pemilik tabel, jadi akses API ditutup sepenuhnya.
-- =====================================================================
-- (Tidak memakai RLS: RLS tanpa policy akan membuat role_admin/mitra/pembeli/lembaga tidak bisa
--  membaca baris apa pun, bertentangan dengan Major User Views. Mencabut hak anon/authenticated sudah cukup.)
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
