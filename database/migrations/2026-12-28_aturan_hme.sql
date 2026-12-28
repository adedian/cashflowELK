-- Aturan Cashflow HME diterapkan ke ELK (28 Des 2026): awalan kode bukti per rekening (Giro Pribadi = BMB/BKB),
-- catatan per baris uraian, Proforma Invoice & Faktur Pajak, centang "Tidak dihitung" di Proyeksi, peran Accounting + hak akses.
-- ADITIF & aman dijalankan ulang; tidak menghapus data dan tidak mengubah kode bukti yang sudah ada
-- (mengganti kode lama Giro Pribadi: berkas terpisah 2026-12-28_kode_lama_giro_pribadi.sql, opsional).
--   mysql -u root cashflow_elk < database/migrations/2026-12-28_aturan_hme.sql
-- Buat backup dulu. URUTAN DEPLOY: jalankan SQL ini LEBIH DULU, baru unggah kodenya. Hosting: lewat phpMyAdmin (tab SQL).
SET NAMES utf8mb4;

ALTER TABLE accounts
  ADD COLUMN IF NOT EXISTS voucher_prefix_in  VARCHAR(10) NULL COMMENT 'awalan kode bukti otomatis untuk mutasi masuk (kosong = BM)' AFTER sort_order,
  ADD COLUMN IF NOT EXISTS voucher_prefix_out VARCHAR(10) NULL COMMENT 'awalan kode bukti otomatis untuk mutasi keluar (kosong = BK)' AFTER voucher_prefix_in;

ALTER TABLE forecast_items
  ADD COLUMN IF NOT EXISTS calc_off TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = baris tidak ikut dihitung di Proyeksi (dicentang pengguna)' AFTER is_active;

ALTER TABLE invoices
  ADD COLUMN IF NOT EXISTS proforma_no   VARCHAR(80)  NULL COMMENT 'No. Proforma Invoice' AFTER invoice_no,
  ADD COLUMN IF NOT EXISTS proforma_date DATE         NULL COMMENT 'Tanggal Proforma Invoice' AFTER proforma_no,
  ADD COLUMN IF NOT EXISTS tax_no        VARCHAR(100) NULL COMMENT 'Faktur Pajak (nama / nomor)' AFTER proforma_date,
  ADD COLUMN IF NOT EXISTS tax_date      DATE         NULL COMMENT 'Tanggal Faktur Pajak' AFTER tax_no;

ALTER TABLE transaction_items
  ADD COLUMN IF NOT EXISTS note VARCHAR(500) NULL COMMENT 'catatan baris' AFTER ref_no;

ALTER TABLE users
  MODIFY COLUMN role ENUM('viewer','accounting','super_admin') NOT NULL;

CREATE TABLE IF NOT EXISTS user_permissions (
  user_id    INT UNSIGNED NOT NULL,
  perm_key   VARCHAR(60)  NOT NULL COMMENT 'modul.aksi, mis. debt_usaha.create',
  effect     ENUM('allow','deny') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, perm_key),
  CONSTRAINT fk_up_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Awalan kode bukti: rekening Giro Pribadi = BMB (masuk) / BKB (keluar).
UPDATE accounts SET voucher_prefix_in = 'BMB', voucher_prefix_out = 'BKB'
 WHERE name LIKE '%Giro Pribadi%' AND voucher_prefix_in IS NULL AND voucher_prefix_out IS NULL;

-- Rekening lain: ikuti awalan yang paling sering dipakai selama ini (rekening tanpa kode tetap BM/BK).
UPDATE accounts a SET a.voucher_prefix_in = (
  SELECT SUBSTRING_INDEX(t.voucher_code, ' ', 1) FROM transactions t
   WHERE t.account_id = a.id AND t.voided_at IS NULL AND t.debit > 0 AND t.voucher_code REGEXP '^[A-Z]{2,6} [0-9]{2}/[0-9]{2}/[0-9]+$'
   GROUP BY SUBSTRING_INDEX(t.voucher_code, ' ', 1) ORDER BY COUNT(*) DESC LIMIT 1)
 WHERE a.voucher_prefix_in IS NULL;
UPDATE accounts a SET a.voucher_prefix_out = (
  SELECT SUBSTRING_INDEX(t.voucher_code, ' ', 1) FROM transactions t
   WHERE t.account_id = a.id AND t.voided_at IS NULL AND t.credit > 0 AND t.voucher_code REGEXP '^[A-Z]{2,6} [0-9]{2}/[0-9]{2}/[0-9]+$'
   GROUP BY SUBSTRING_INDEX(t.voucher_code, ' ', 1) ORDER BY COUNT(*) DESC LIMIT 1)
 WHERE a.voucher_prefix_out IS NULL;

-- Hak akses akun DB aplikasi yang dibatasi per tabel (lokal; ganti nama akun/host sesuai .env):
--   GRANT SELECT, INSERT, UPDATE, DELETE ON cashflow_elk.user_permissions TO 'cashflow_elk_app'@'127.0.0.1';
