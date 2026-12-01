-- BR-1: Seorang pembeli tidak boleh memiliki lebih dari 3 pesanan aktif
-- (status 'Diproses' atau 'Siap Diambil') dalam satu waktu.
-- Implementasi sesuai Laporan 3, Tabel 2: trigger trg_cek_pesanan_aktif
-- (BEFORE INSERT Pesanan) + partial index idx_pesanan_aktif.

CREATE OR REPLACE FUNCTION fn_cek_pesanan_aktif()
RETURNS trigger
LANGUAGE plpgsql
AS $$
DECLARE v_aktif INT;
BEGIN
  IF NEW.status_pesanan NOT IN ('Diproses', 'Siap Diambil') THEN
    RETURN NEW;
  END IF;

  -- Kunci baris pengguna agar dua INSERT bersamaan tidak sama-sama lolos.
  PERFORM 1 FROM Pengguna WHERE ID_Pengguna = NEW.ID_Pengguna FOR UPDATE;

  -- Memakai partial index idx_pesanan_aktif.
  SELECT COUNT(*) INTO v_aktif FROM Pesanan
  WHERE ID_Pengguna = NEW.ID_Pengguna
    AND status_pesanan IN ('Diproses', 'Siap Diambil');

  IF v_aktif >= 3 THEN
    RAISE EXCEPTION 'Pembeli % sudah memiliki % pesanan aktif (maks. 3)', NEW.ID_Pengguna, v_aktif;
  END IF;
  RETURN NEW;
END; $$;

DROP TRIGGER IF EXISTS trg_cek_pesanan_aktif ON Pesanan;
CREATE TRIGGER trg_cek_pesanan_aktif
BEFORE INSERT ON Pesanan
FOR EACH ROW EXECUTE FUNCTION fn_cek_pesanan_aktif();
