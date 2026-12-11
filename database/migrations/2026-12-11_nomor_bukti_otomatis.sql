-- Kode bukti Mutasi Bank otomatis (mengikuti Cashflow MRB): penghitung nomor atomik untuk "BM/BK yy/mm/nnn".
-- Aman dijalankan ulang.
CREATE TABLE IF NOT EXISTS number_seq (
  k VARCHAR(40) NOT NULL,
  n INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
