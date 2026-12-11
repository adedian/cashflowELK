-- Mutasi Bank: bila Pihak (penerima/pembayar) adalah rekening internal, mutasi lawannya otomatis tercatat di rekening itu
-- (keluar <-> masuk), meniru Cashflow MRB.
--   * accounts.party_id        : Pihak (master Customer) yang mewakili rekening internal ini. NULL = tidak ada mutasi otomatis.
--   * transactions.mirror_of   : id mutasi asal; terisi = mutasi lawan otomatis (tidak diubah / dibatalkan sendiri).
-- ADITIF & aman dijalankan ulang. Tidak menghapus data.
--   Jalankan sebagai root (user aplikasi tidak punya hak ALTER):
--   mysql -u root cashflow_elk < database/migrations/2026-12-11_mutasi_lawan_otomatis.sql
-- URUTAN: jalankan SQL ini LEBIH DULU, baru pakai kodenya.
SET NAMES utf8mb4;

ALTER TABLE accounts     ADD COLUMN IF NOT EXISTS party_id  INT UNSIGNED NULL COMMENT 'Pihak (parties.id) yang mewakili rekening ini: mutasi ke/dari pihak ini otomatis tercatat di rekening ini' AFTER account_holder;
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS mirror_of BIGINT UNSIGNED NULL COMMENT 'mutasi asal; terisi = mutasi lawan otomatis (tak diubah/dibatalkan sendiri)';
ALTER TABLE transactions ADD KEY IF NOT EXISTS ix_tx_mirror (mirror_of);
