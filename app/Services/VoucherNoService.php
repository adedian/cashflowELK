<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Penomoran Kode bukti Mutasi Bank otomatis. SEMUA bukti bank memakai satu format: "<AWALAN> <tahun 2 digit>/<bulan>/<urut 3 digit>",
 * mis. "BK 26/12/001", "BM 26/12/005", "BML 26/11/001", "BKL 26/11/002". Urut dimulai 001 tiap REKENING + awalan + bulan + tahun (setiap rekening punya nomor urut sendiri, tidak berbagi dengan rekening lain).
 * Awalan mengikuti rekening & arah (Masuk / Keluar) yang sudah dipakai rekening itu (BCA Giro = BM / BK, BCA Loan = BML / BKL).
 * Bentuk lama "<AWALAN> <bulan>/<urut>" (mis. "BM 10/13") dikonversi oleh migrasi 2026-12-09 dan, bila masih diketik / diimpor,
 * diubah otomatis oleh normalize() ke bentuk baru. Nomor Transfer Antar Rekening ("26/12/001", tanpa awalan huruf) tidak ikut.
 */
final class VoucherNoService
{
    private const DEFAULT = ['in' => 'BM', 'out' => 'BK'];
    private const ANY = '^[A-Z]+ [0-9]{2}/[0-9]+(/[0-9]+)?$';

    /** Awalan kode untuk rekening + arah, dari kode yang sudah ada (yang paling sering dipakai); cadangan: awalan arah sebaliknya dengan K↔M, lalu BM / BK. */
    public static function prefix(int $accountId, string $dir): string
    {
        $dir = $dir === 'out' ? 'out' : 'in';
        $found = self::dominant($accountId, $dir);
        if ($found !== null) {
            return $found;
        }
        $other = self::dominant($accountId, $dir === 'in' ? 'out' : 'in');
        if ($other !== null && preg_match('/^B[KM]/', $other)) {
            return ($dir === 'in' ? 'BM' : 'BK') . substr($other, 2);
        }
        return self::DEFAULT[$dir];
    }

    private static function dominant(int $accountId, string $dir): ?string
    {
        $col = $dir === 'in' ? 'debit' : 'credit';
        $rows = Db::all(
            "SELECT SUBSTRING_INDEX(voucher_code, ' ', 1) AS p, COUNT(*) AS n FROM transactions
             WHERE account_id = ? AND $col > 0 AND voucher_code REGEXP ?
             GROUP BY p ORDER BY n DESC LIMIT 1",
            [$accountId, self::ANY]
        );
        return $rows ? (string) $rows[0]['p'] : null;
    }

    /** Nomor urut terbesar yang sudah dipakai REKENING ini pada awalan + tahun + bulan ini; transaksi yang dibatalkan ikut dihitung agar nomor tidak dipakai ulang. */
    private static function lastSeq(int $accountId, string $prefix, string $date): int
    {
        $max = Db::val(
            "SELECT MAX(CAST(SUBSTRING_INDEX(voucher_code, '/', -1) AS UNSIGNED)) FROM transactions WHERE account_id = ? AND voucher_code REGEXP ?",
            [$accountId, '^' . $prefix . ' ' . date('y', strtotime($date)) . '/' . date('m', strtotime($date)) . '/[0-9]+$']
        );
        return (int) $max;
    }

    private static function format(string $prefix, string $date, int $seq): string
    {
        return $prefix . ' ' . date('y/m', strtotime($date)) . '/' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Ubah kode bentuk lama ("BM 03/16") atau urut tanpa nol ("BM 26/03/16") menjadi bentuk baku "BM 26/03/016".
     * Tahun diambil dari tanggal transaksi (tanpa tanggal: tahun berjalan). Teks lain (mis. "26/12/001", nomor rekening) dikembalikan apa adanya.
     */
    public static function normalize(?string $code, ?string $date = null): ?string
    {
        if ($code === null) {
            return null;
        }
        $c = trim((string) preg_replace('/\s+/', ' ', $code));
        $ts = $date !== null && $date !== '' ? strtotime($date) : false;
        $yy = $ts ? date('y', $ts) : date('y');
        if (preg_match('/^([A-Za-z]{2,4}) (\d{2})\/(\d{1,4})$/', $c, $m)) {
            return strtoupper($m[1]) . ' ' . $yy . '/' . $m[2] . '/' . str_pad((string) (int) $m[3], 3, '0', STR_PAD_LEFT);
        }
        if (preg_match('/^([A-Za-z]{2,4}) (\d{2})\/(\d{2})\/(\d{1,4})$/', $c, $m)) {
            return strtoupper($m[1]) . ' ' . $m[2] . '/' . $m[3] . '/' . str_pad((string) (int) $m[4], 3, '0', STR_PAD_LEFT);
        }
        return $c === '' ? '' : $code;
    }

    /** Usulan kode berikutnya (tidak menaikkan penghitung): untuk diisikan di formulir. */
    public static function peek(int $accountId, string $date, string $dir): string
    {
        $dir = $dir === 'out' ? 'out' : 'in';
        $p = self::prefix($accountId, $dir);
        return self::format($p, $date, self::lastSeq($accountId, $p, $date) + 1);
    }

    /**
     * Kode berikutnya yang pasti (dipakai saat menyimpan transaksi tanpa kode). Panggil di dalam transaksi DB.
     * Penghitung number_seq menjaga dua penyimpanan bersamaan tidak mendapat nomor yang sama; nomor tidak pernah di bawah kode yang sudah ada.
     */
    public static function assign(int $accountId, string $date, string $dir): string
    {
        $dir = $dir === 'out' ? 'out' : 'in';
        $p = self::prefix($accountId, $dir);
        $last = self::lastSeq($accountId, $p, $date);
        $k = 'V' . $accountId . $p . date('Ym', strtotime($date)) . 'n';
        Db::q('INSERT INTO number_seq (k, n) VALUES (?, LAST_INSERT_ID(?)) ON DUPLICATE KEY UPDATE n = LAST_INSERT_ID(GREATEST(n, ?) + 1)', [$k, $last + 1, $last]);
        return self::format($p, $date, (int) Db::val('SELECT LAST_INSERT_ID()'));
    }
}
