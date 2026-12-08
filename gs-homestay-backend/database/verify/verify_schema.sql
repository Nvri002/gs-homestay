-- =====================================================================
-- Verifikasi: skema hasil Migration Laravel IDENTIK dengan gs_homestay.sql (versi FINAL)
--
-- Persiapan (sekali):
--   1) Impor gs_homestay.sql ke database pembanding bernama gs_homestay_ref:
--        sed 's/gs_homestay/gs_homestay_ref/g' gs_homestay.sql | mysql -u root -p
--   2) Jalankan migration ke database gs_homestay:  php artisan migrate:fresh --seed
--   3) Jalankan file ini:  mysql -u root -p < database/verify/verify_schema.sql
--
-- Hasil yang benar: SETIAP query di bawah mengembalikan 0 baris.
-- Jika ada baris, kolom hanya_di menunjukkan skema mana yang memilikinya.
-- Tabel di luar 5 tabel bisnis (migrations, personal_access_tokens, ...) diabaikan.
-- =====================================================================
SET @a = 'gs_homestay';       -- hasil migration
SET @b = 'gs_homestay_ref';   -- hasil impor gs_homestay.sql

-- 1. Kolom: nama, urutan, tipe, NULL/NOT NULL, default, auto_increment, collation
SELECT 'KOLOM' AS jenis, GROUP_CONCAT(s) AS hanya_di,
       TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE,
       COLUMN_DEFAULT, EXTRA, COLLATION_NAME
FROM (
  SELECT TABLE_SCHEMA AS s, TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE,
         IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLLATION_NAME
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA IN (@a, @b)
    AND TABLE_NAME IN ('akun','homestay','kamar','pemesanan','bukti_pembayaran')
) k
GROUP BY TABLE_NAME, COLUMN_NAME, ORDINAL_POSITION, COLUMN_TYPE, IS_NULLABLE,
         COLUMN_DEFAULT, EXTRA, COLLATION_NAME
HAVING COUNT(*) = 1;

-- 2. Indeks (primary key, unique, indeks foreign key)
SELECT 'INDEKS' AS jenis, GROUP_CONCAT(s) AS hanya_di,
       TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE
FROM (
  SELECT TABLE_SCHEMA AS s, TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE
  FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA IN (@a, @b)
    AND TABLE_NAME IN ('akun','homestay','kamar','pemesanan','bukti_pembayaran')
) i
GROUP BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME, NON_UNIQUE
HAVING COUNT(*) = 1;

-- 3. Foreign key: nama, kolom, tabel/kolom acuan, aturan ON UPDATE / ON DELETE
SELECT 'FOREIGN KEY' AS jenis, GROUP_CONCAT(s) AS hanya_di,
       TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME,
       REFERENCED_COLUMN_NAME, UPDATE_RULE, DELETE_RULE
FROM (
  SELECT k.TABLE_SCHEMA AS s, k.TABLE_NAME, k.CONSTRAINT_NAME, k.COLUMN_NAME,
         k.REFERENCED_TABLE_NAME, k.REFERENCED_COLUMN_NAME, r.UPDATE_RULE, r.DELETE_RULE
  FROM information_schema.KEY_COLUMN_USAGE k
  JOIN information_schema.REFERENTIAL_CONSTRAINTS r
    ON r.CONSTRAINT_SCHEMA = k.TABLE_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
   AND r.TABLE_NAME = k.TABLE_NAME
  WHERE k.TABLE_SCHEMA IN (@a, @b) AND k.REFERENCED_TABLE_NAME IS NOT NULL
) f
GROUP BY TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME,
         REFERENCED_COLUMN_NAME, UPDATE_RULE, DELETE_RULE
HAVING COUNT(*) = 1;

-- 4. Mesin penyimpanan & collation tabel
SELECT 'TABEL' AS jenis, GROUP_CONCAT(s) AS hanya_di, TABLE_NAME, ENGINE, TABLE_COLLATION
FROM (
  SELECT TABLE_SCHEMA AS s, TABLE_NAME, ENGINE, TABLE_COLLATION
  FROM information_schema.TABLES
  WHERE TABLE_SCHEMA IN (@a, @b)
    AND TABLE_NAME IN ('akun','homestay','kamar','pemesanan','bukti_pembayaran')
) t
GROUP BY TABLE_NAME, ENGINE, TABLE_COLLATION
HAVING COUNT(*) = 1;

-- 5. Tabel asing di database hasil migration (yang diizinkan hanya Sanctum + pencatat migrasi Laravel)
SELECT 'TABEL ASING' AS jenis, TABLE_SCHEMA AS di, TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = @a
  AND TABLE_NAME NOT IN ('akun','homestay','kamar','pemesanan','bukti_pembayaran',
                         'personal_access_tokens','migrations');
