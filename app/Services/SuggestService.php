<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Saran untuk kolom pencarian (dropdown): nilai yang SUDAH ADA di database (pihak, supplier, customer, kode bukti, nomor, dst.),
 * dikelompokkan per jenis, yang paling sering dipakai dulu. Tanpa tabel baru; selalu mengikuti data. Hanya kolom pada daftar putih di bawah.
 * Kolom teks panjang (uraian/keterangan) baru disarankan setelah pengguna mengetik minimal 2 huruf.
 */
final class SuggestService
{
    /** Per lingkup: [tabel, kolom, label jenis, syarat tambahan, minimal huruf ketikan agar disarankan] */
    private const SCOPES = [
        'transactions' => [
            ['transactions', 'counterparty', 'Pihak', 'voided_at IS NULL', 0],
            ['transactions', 'voucher_code', 'Kode bukti', 'voided_at IS NULL', 0],
            ['transactions', 'ref_no', 'No. referensi', 'voided_at IS NULL', 1],
            ['transactions', 'description', 'Uraian', 'voided_at IS NULL', 2],
        ],
        'invoices' => [
            ['invoices', 'customer', 'Customer', '', 0],
            ['invoices', 'invoice_no', 'No. invoice / SJ', '', 0],
            ['invoices', 'salesperson', 'Sales', '', 0],
            ['invoices', 'project_name', 'Proyek', '', 1],
            ['invoices', 'pay_ref', 'Kode bukti', '', 1],
            ['invoices', 'description', 'Keterangan', '', 2],
        ],
        'debts' => [
            ['debts', 'supplier', 'Supplier / pemberi', 'voided_at IS NULL', 0],
            ['debts', 'ref_no', 'Nomor', 'voided_at IS NULL', 0],
            ['debts', 'source_account', 'Rekening', 'voided_at IS NULL', 1],
            ['debts', 'description', 'Keterangan', 'voided_at IS NULL', 2],
        ],
        'notes' => [
            ['notes', 'title', 'Judul', '', 0],
        ],
        'audit' => [
            ['audit_logs', 'username', 'Pengguna', '', 0],
            ['audit_logs', 'ip', 'Alamat IP', '', 1],
            ['audit_logs', 'summary', 'Ringkasan', '', 2],
        ],
    ];

    private const PER_SOURCE = 7;
    private const PER_SOURCE_EMPTY = 5;   // tanpa ketikan: sebaran beberapa jenis, bukan satu jenis saja
    private const TOTAL = 14;
    private const MAX_LEN = 120;

    public static function scopes(): array
    {
        return array_keys(self::SCOPES);
    }

    /** @return list<array{v:string,t:string,n:int}> */
    public static function lookup(string $scope, string $q): array
    {
        if (!isset(self::SCOPES[$scope])) {
            return [];
        }
        $q = trim((string) preg_replace('/\s+/', ' ', $q));
        $q = mb_substr($q, 0, 60);
        $len = mb_strlen($q);
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $pre = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $per = $q === '' ? self::PER_SOURCE_EMPTY : self::PER_SOURCE;
        $out = [];
        $seen = [];
        foreach (self::SCOPES[$scope] as [$tbl, $col, $label, $extra, $minLen]) {
            if ($len < $minLen) {
                continue;
            }
            $sql = "SELECT TRIM($col) AS v, COUNT(*) AS n FROM $tbl WHERE $col IS NOT NULL AND $col <> '' AND CHAR_LENGTH($col) <= " . self::MAX_LEN
                . ($extra !== '' ? " AND $extra" : '');
            $p = [];
            if ($q !== '') {
                $sql .= " AND $col LIKE ?";
                $p[] = $like;
            }
            $sql .= " GROUP BY v";
            if ($q !== '') {
                $sql .= " ORDER BY (v LIKE ?) DESC, n DESC, v LIMIT " . $per;
                $p[] = $pre;
            } else {
                $sql .= ' ORDER BY n DESC, v LIMIT ' . $per;
            }
            foreach (Db::all($sql, $p) as $r) {
                $v = (string) $r['v'];
                $k = mb_strtolower($v);
                if ($v === '' || isset($seen[$k])) {
                    continue;
                }
                $seen[$k] = true;
                $out[] = ['v' => $v, 't' => $label, 'n' => (int) $r['n'], 'pre' => $q !== '' && mb_stripos($v, $q) === 0 ? 1 : 0];
            }
        }
        if ($q !== '') {
            // ada ketikan: awalan yang cocok lebih dulu, lalu yang paling sering dipakai; urutan jenis sebagai pemutus seri
            $idx = 0;
            foreach ($out as &$o) {
                $o['i'] = $idx++;
            }
            unset($o);
            usort($out, static fn($a, $b) => [$b['pre'], $b['n'], $a['i']] <=> [$a['pre'], $a['n'], $b['i']]);
        }   // tanpa ketikan: urutan jenis seperti di daftar, dalam jenis yang paling sering dulu
        $out = array_slice($out, 0, self::TOTAL);
        return array_map(static fn($o) => ['v' => $o['v'], 't' => $o['t'], 'n' => $o['n']], $out);
    }
}
