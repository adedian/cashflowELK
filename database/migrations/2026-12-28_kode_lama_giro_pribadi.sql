-- OPSIONAL: ganti kode bukti LAMA rekening Giro Pribadi: "BM yy/mm/nnn" -> "BMB yy/mm/nnn", "BK ..." -> "BKB ...".
-- Nomor urut tetap. Ini MENGUBAH data yang sudah ada (bukti yang sudah dicetak masih memakai kode lama).
-- Jalankan sesudah 2026-12-28_aturan_hme.sql, dan hanya bila kode lama memang ingin diseragamkan. Buat backup dulu.
--   mysql -u root cashflow_elk < database/migrations/2026-12-28_kode_lama_giro_pribadi.sql
SET NAMES utf8mb4;

-- salinan kode pada Piutang Lampu yang menunjuk transaksi itu ikut diganti (dikerjakan lebih dulu)
UPDATE invoices i JOIN transactions t ON t.id = i.pay_tx_id JOIN accounts a ON a.id = t.account_id
   SET i.pay_ref = CONCAT(IF(t.voucher_code LIKE 'BM %', 'BMB', 'BKB'), SUBSTRING(t.voucher_code, 3)), i.updated_at = i.updated_at
 WHERE a.name LIKE '%Giro Pribadi%' AND i.pay_ref = t.voucher_code AND (t.voucher_code LIKE 'BM %' OR t.voucher_code LIKE 'BK %');

UPDATE transactions t JOIN accounts a ON a.id = t.account_id
   SET t.voucher_code = CONCAT(IF(t.voucher_code LIKE 'BM %', 'BMB', 'BKB'), SUBSTRING(t.voucher_code, 3)), t.updated_at = t.updated_at
 WHERE a.name LIKE '%Giro Pribadi%' AND (t.voucher_code LIKE 'BM %' OR t.voucher_code LIKE 'BK %');

-- halaman yang sedang terbuka menyegarkan diri
UPDATE data_versions SET version = version + 1 WHERE scope IN ('transactions', 'invoices');
