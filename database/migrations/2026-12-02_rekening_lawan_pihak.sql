-- Master Rekening Lawan = turunan Customer (disamakan dengan Cashflow HME): satu rekening lawan = Pihak (customer/supplier) + Bank + No. rekening + Nama pemilik.
-- Migrasi ADITIF & idempotent: hanya menambah kolom NULL dan mengisi master dari teks yang sudah ada di transaksi; tidak mengubah/menghapus transaksi.
--   mysql -u root cashflow_elk < database/migrations/2026-12-02_rekening_lawan_pihak.sql
-- Buat backup dulu. Hosting InfinityFree: jalankan lewat phpMyAdmin (tab SQL).
SET NAMES utf8mb4;

ALTER TABLE counterparty_accounts
  ADD COLUMN IF NOT EXISTS party_id INT UNSIGNED NULL COMMENT 'pemilik rekening (parties.id); NULL = belum dihubungkan' AFTER label,
  ADD COLUMN IF NOT EXISTS bank_name VARCHAR(80) NULL AFTER party_id,
  ADD COLUMN IF NOT EXISTS account_no VARCHAR(40) NULL AFTER bank_name,
  ADD COLUMN IF NOT EXISTS account_holder VARCHAR(160) NULL COMMENT 'nama pemilik rekening (a.n. di buku tabungan), bisa berbeda dari Pihak' AFTER account_no;

ALTER TABLE counterparty_accounts
  ADD INDEX IF NOT EXISTS ix_cpa_party (party_id),
  ADD INDEX IF NOT EXISTS ix_cpa_no (account_no);

-- Isi master dari teks "Bank / rekening pihak" yang sudah dipakai transaksi (hanya yang belum ada di master).
INSERT IGNORE INTO counterparty_accounts (label)
SELECT DISTINCT TRIM(counterparty_detail) FROM transactions
WHERE counterparty_detail IS NOT NULL AND TRIM(counterparty_detail) <> '';

-- Pihak = customer yang namanya tercatat di transaksi pemakai rekening itu (hanya bila tepat satu pihak yang memakainya).
UPDATE counterparty_accounts c
  JOIN (SELECT TRIM(counterparty_detail) AS d, MIN(TRIM(counterparty)) AS cp, COUNT(DISTINCT TRIM(counterparty)) AS n
          FROM transactions
         WHERE counterparty_detail IS NOT NULL AND TRIM(counterparty_detail) <> '' AND counterparty IS NOT NULL AND TRIM(counterparty) <> ''
         GROUP BY TRIM(counterparty_detail)
        HAVING n = 1) x ON x.d = c.label
  JOIN parties p ON p.name = x.cp
   SET c.party_id = p.id, c.updated_at = c.updated_at
 WHERE c.party_id IS NULL;

-- Bagian terstruktur dibaca dari label "<Bank> <No>" (label bebas tanpa bank + 6–30 digit dibiarkan kosong).
UPDATE counterparty_accounts
   SET account_no = REGEXP_SUBSTR(label, '[0-9]{6,30}$'),
       bank_name = LEFT(TRIM(SUBSTRING(label, 1, CHAR_LENGTH(label) - CHAR_LENGTH(REGEXP_SUBSTR(label, '[0-9]{6,30}$')))), 80),
       updated_at = updated_at
 WHERE account_no IS NULL AND label REGEXP '^.*[^ ] +[0-9]{6,30}$';
