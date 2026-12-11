-- Transaksi: tanda "Data belum komplit" (sama seperti Cashflow MRB).
--  * transactions.incomplete : 1 = data transaksi belum lengkap (dicentang pengguna di formulir), 0 = komplit (bawaan)
-- ADITIF & aman dijalankan ulang; tidak mengubah data yang ada. Buat backup dulu.
--   mysql -u root cashflow_elk < database/migrations/2026-12-11_data_belum_komplit.sql
-- URUTAN DEPLOY: jalankan SQL ini LEBIH DULU, baru unggah kodenya. Hosting InfinityFree: lewat phpMyAdmin (tab SQL).
SET NAMES utf8mb4;

ALTER TABLE transactions
  ADD COLUMN IF NOT EXISTS incomplete TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = data belum komplit (centang pada formulir)' AFTER flag;
ALTER TABLE transactions ADD KEY IF NOT EXISTS ix_tx_incomplete (incomplete);
