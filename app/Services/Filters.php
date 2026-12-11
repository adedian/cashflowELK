<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Request;

/** Membaca & memvalidasi filter dari query string (semua nilai divalidasi sebelum dipakai di SQL terikat). */
final class Filters
{
    public const TUTUP_COOKIE = 'cf_tutup_bulan';              // Mutasi Bank: "YYYY-MM-DD..YYYY-MM-DD" (juga "YYYY-MM"; nilai lama "1" = bulan berjalan)
    public const TUTUP_PIUTANG_COOKIE = 'cf_tutup_piutang';    // Piutang Usaha (hanya Super Admin): bulan-bulan terpilih di filter Bulan, "YYYY-MM,YYYY-MM,..."

    /** Bulan-bulan yang "ditutup" di Piutang Usaha menurut cookie (urut naik, "YYYY-MM"), atau null. */
    public static function tutupMonths(string $cookie): ?array
    {
        $v = (string) ($_COOKIE[$cookie] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])(,\d{4}-(0[1-9]|1[0-2])){0,59}$/', $v)) {
            return null;
        }
        $m = array_values(array_unique(explode(',', $v)));
        sort($m);
        return $m;
    }

    /** Rentang tanggal "Tutup bulan" menurut cookie, [dari, sampai] (YYYY-MM-DD), atau null. */
    public static function tutupRange(string $cookie): ?array
    {
        $v = (string) ($_COOKIE[$cookie] ?? '');
        if ($v === '1') {
            $v = date('Y-m');
        }
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $v)) {
            return [$v . '-01', date('Y-m-t', strtotime($v . '-01'))];
        }
        if (preg_match('/^(\d{4}-\d{2}-\d{2})\.\.(\d{4}-\d{2}-\d{2})$/', $v, $m)) {
            $a = self::date($m[1]);
            $b = self::date($m[2]);
            if ($a !== null && $b !== null) {
                return $a <= $b ? [$a, $b] : [$b, $a];
            }
        }
        return null;
    }

    public static function date(?string $v): ?string
    {
        $v = trim((string) $v);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return $v;
    }

    /** Periode bawaan: tahun dari transaksi terakhir (atau tahun berjalan bila belum ada data). */
    public static function defaultPeriod(): array
    {
        $last = LedgerService::lastTxDate();
        $y = $last ? (int) substr($last, 0, 4) : (int) date('Y');
        return [sprintf('%04d-01-01', $y), sprintf('%04d-12-31', $y)];
    }

    public static function dashboard(Request $r): array
    {
        [$df, $dt] = self::defaultPeriod();
        $all = $r->str('period') === 'all';
        $from = $all ? null : (self::date($r->str('from')) ?? $df);
        $to = $all ? null : (self::date($r->str('to')) ?? $dt);
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        $acc = $r->int('account');
        return ['from' => $from, 'to' => $to, 'account' => $acc > 0 ? $acc : null, 'period' => $all ? 'all' : ''];
    }

    public static function transactions(Request $r): array
    {
        $from = self::date($r->str('from'));
        $to = self::date($r->str('to'));
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        // "Tutup bulan": cookie (rentang tanggal dipilih + kotak centang di daftar Transaksi; bertahan sampai dicentang ulang) memaksa
        // periode = rentang itu, walau aplikasi ditutup/refresh.
        $tr = self::tutupRange(self::TUTUP_COOKIE);
        $tutup = $tr !== null;
        if ($tutup) {
            [$from, $to] = $tr;
        }
        $dir = $r->str('dir');
        $kind = $r->str('kind');
        $q = mb_substr($r->str('q'), 0, 100);
        return [
            'from' => $from, 'to' => $to,
            'account' => $r->int('account') ?: null, 'category' => $r->int('category') ?: null, 'project' => $r->int('project') ?: null,
            'dir' => in_array($dir, ['in', 'out'], true) ? $dir : '',
            'kind' => in_array($kind, ['pendapatan', 'biaya', 'pajak', 'pembiayaan', 'transfer', 'lainnya'], true) ? $kind : '',
            'party' => mb_substr(trim($r->str('party')), 0, 190),
            'status' => in_array($r->str('status'), ['komplit', 'belum'], true) ? $r->str('status') : '',   // status data: komplit | belum (belum komplit)
            'q' => $q, 'flagged' => $r->str('flagged') === '1', 'tutup' => $tutup, 'tutup_from' => $tr[0] ?? null, 'tutup_to' => $tr[1] ?? null,
        ];
    }
}
