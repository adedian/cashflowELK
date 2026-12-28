<?php /** @var array $f @var array $res @var array $base @var array $proofs @var bool $isAdmin @var string $today */
$rows = $res['rows'];
$tot = $res['tot'];
$link = static fn(array $over) => url('/debts') . '?' . qs_merge($base, $over);
$loan = \App\Services\DebtService::isLoan($f['category']);   // Hutang Direksi: Lama pinjaman & Rekening penerima menggantikan Jatuh tempo & Rekening sumber
$accLbl = $loan ? 'Rekening penerima' : 'Rekening sumber';
$stPill = static function (array $r) use ($loan): string {
    $m = ['lunas' => ['pill-green', 'Lunas'], 'sebagian' => ['pill-yellow', 'Dibayar Sebagian'], 'belum' => ['pill-red', 'Belum Dibayar']][$r['status']];
    $o = '<div class="st-wrap"><span class="pill ' . $m[0] . '">' . $m[1] . '</span>';
    if ($loan) {
        // pinjaman direksi tidak memakai jatuh tempo
    } elseif ($r['due'] && $r['due']['status'] === 'late') {
        $o .= '<div class="st-extra"><span class="pill pill-red">Terlambat</span></div>';
    } elseif ($r['due'] && $r['due']['status'] === 'today') {
        $o .= '<div class="st-extra"><span class="pill pill-yellow">Jatuh tempo hari ini</span></div>';
    }
    return $o . '</div>';
};
?>
<div class="grid g-4 mb-2">
  <div class="card stat"><div class="k">Total hutang</div><div class="v num"><?= e(money($tot['a'])) ?></div><div class="d"><?= number_format($res['total'], 0, ',', '.') ?> hutang pada filter ini</div></div>
  <div class="card stat"><div class="k">Sudah dibayar</div><div class="v num pos"><?= e(money($tot['p'])) ?></div></div>
  <div class="card stat"><div class="k">Sisa hutang</div><div class="v num neg"><?= e(money($tot['o'])) ?></div></div>
  <?php if ($loan): ?>
  <div class="card stat"><div class="k">Pinjaman terlama</div><div class="v num"><?= $tot['longest'] !== null ? (int) $tot['longest'] . ' hari' : '-' ?></div><div class="d">pinjaman yang belum lunas, dihitung sampai hari ini</div></div>
  <?php else: ?>
  <div class="card stat"><div class="k">Terlambat</div><div class="v num <?= (int) $tot['late_n'] > 0 ? 'neg' : '' ?>"><?= e(money($tot['late_amt'])) ?></div><div class="d"><?= (int) $tot['late_n'] ?> hutang melewati jatuh tempo</div></div>
  <?php endif; ?>
</div>
<?php $groups = group_by_month($rows, $loan ? 'debt_date' : 'due_date'); ?>
<?php if (!$rows): ?>
  <div class="card card-flush"><div class="empty"><svg class="i"><use href="#i-file"/></svg><p>Belum ada <?= e(mb_strtolower(\App\Services\DebtService::CATEGORIES[$f['category']] ?? 'hutang')) ?> yang cocok dengan filter.</p></div></div>
<?php else: ?>
  <?= \App\Core\View::partial('partials/ym_filter', ['groups' => $groups]) ?>
  <?php foreach ($groups as $ym => $grp):
      $sA = $sP = $sO = '0.00'; $lateN = 0; $lateA = '0.00';
      foreach ($grp as $x) {
          if ($x['voided_at'] !== null) { continue; }
          $sA = bcadd($sA, (string) $x['amount'], 2);
          $sP = bcadd($sP, (string) $x['paid'], 2);
          $rem = bccomp((string) $x['remaining'], '0', 2) > 0 ? (string) $x['remaining'] : '0.00';
          $sO = bcadd($sO, $rem, 2);
          if (!$loan && $x['due'] && $x['due']['status'] === 'late' && bccomp($rem, '0', 2) > 0) { $lateN++; $lateA = bcadd($lateA, $rem, 2); }
      }
  ?>
  <section class="card card-flush m-sec" id="m-<?= e($ym ?: 'none') ?>">
    <div class="card-head"><h2><?= e(month_label((string) $ym)) ?></h2><span class="muted m-meta"><?= $loan ? 'tanggal setoran' : 'jatuh tempo' ?> · <?= count($grp) ?> hutang</span></div>
    <div class="table-wrap">
      <table class="tbl stack debts m-tbl">
        <thead><tr><th><?= $loan ? 'Lama pinjaman' : 'Jatuh tempo' ?></th><th><?= $loan ? 'Direksi' : 'Supplier' ?> / keterangan</th><th class="c-acc"><?= $accLbl ?></th><th class="r">Nominal</th><th class="r c-paid">Dibayar</th><th class="r">Sisa</th><th>Status</th><th class="c-link">Terhubung</th><th class="c-act"></th></tr></thead>
        <tbody>
        <?php foreach ($grp as $r): $href = url('/debts/' . (int) $r['id']); ?>
        <tr class="<?= $r['voided_at'] !== null ? 'voided' : '' ?>" data-href="<?= e($href) ?>">
          <?php if ($loan): ?>
          <td data-label="Lama pinjaman" class="nowrap"><?php if ($r['loan_days'] !== null): ?><b><?= (int) $r['loan_days'] ?> hari</b><?php elseif ($r['debt_date']): ?><span class="muted">Tgl. pelunasan tidak diketahui</span><?php else: ?><span class="muted">Tgl. setoran belum diisi</span><?php endif; ?>
            <?php if ($r['debt_date']): ?><div class="sub">sejak <?= e(fmt_date($r['debt_date'])) ?><?= $r['status'] === 'lunas' && $r['last_pay'] ? ' · lunas ' . e(fmt_date($r['last_pay'])) : '' ?></div><?php endif; ?></td>
          <?php else: ?>
          <td data-label="Jatuh tempo" class="nowrap"><?= $r['category'] !== 'usaha' ? '<span class="muted">—</span>' : ($r['due_date'] ? e(fmt_date($r['due_date'])) : '<span class="muted">Belum ditentukan</span>') ?><?php if ($r['due'] && $r['due']['status'] !== 'late'): ?><div class="sub"><?= e($r['due']['rel']) ?></div><?php elseif ($r['due']): ?><div class="sub neg"><?= e($r['due']['rel']) ?></div><?php endif; ?></td>
          <?php endif; ?>
          <td data-label="<?= $loan ? 'Direksi' : 'Supplier' ?>" class="desc"><a href="<?= e($href) ?>" style="color:inherit;font-weight:600"><?= e($r['supplier']) ?></a>
            <div class="sub"><?= e($r['description'] ?? '') ?><?= $r['ref_no'] ? ' · ' . e($r['ref_no']) : '' ?><span class="d-acc"><?= $r['source_account'] ? ' · ' . e($r['source_account']) : '' ?></span></div></td>
          <td data-label="<?= $accLbl ?>" class="c-acc"><?= e($r['source_account'] ?? '') ?></td>
          <td data-label="Nominal" class="r num"><?= e(money($r['amount'], false)) ?></td>
          <td data-label="Dibayar" class="r num c-paid"><?= e(money($r['paid'], false)) ?></td>
          <td data-label="Sisa" class="r num <?= bccomp($r['remaining'], '0', 2) > 0 ? 'neg' : '' ?>"><?= e(money($r['remaining'], false)) ?></td>
          <td data-label="Status" class="nowrap"><?= $r['voided_at'] !== null ? '<span class="pill pill-gray">Dibatalkan</span>' : $stPill($r) ?></td>
          <td data-label="Terhubung" class="c-link"><?= bank_pills($proofs[(int) $r['id']] ?? null, $href, 'Mutasi Keluar') ?></td>
          <td class="nowrap no-print c-act"><?php if (!empty($canPay) && $r['voided_at'] === null && bccomp($r['remaining'], '0', 2) > 0): ?><a class="btn btn-sm" href="<?= e(url('/transactions/new?ref=debt:' . (int) $r['id'])) ?>" title="Catat pembayaran lewat menu Transaksi (Mutasi Keluar)">Bayar</a> <?php endif; ?><a class="btn btn-ghost btn-sm" href="<?= e($href) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
        </tbody>
        <tfoot class="m-sum"><tr>
          <td class="blank"></td>
          <th scope="row">Total <?= e(month_label((string) $ym)) ?><?php if ($lateN): ?><div class="sub neg">terlambat <?= (int) $lateN ?> hutang · <?= e(money($lateA)) ?></div><?php endif; ?></th>
          <td class="blank c-acc"></td>
          <td data-label="Nominal" class="r num"><b><?= e(money($sA, false)) ?></b></td>
          <td data-label="Dibayar" class="r num c-paid"><b><?= e(money($sP, false)) ?></b></td>
          <td data-label="Sisa" class="r num <?= bccomp($sO, '0', 2) > 0 ? 'neg' : '' ?>"><b><?= e(money($sO, false)) ?></b></td>
          <td class="blank"></td>
          <td class="blank c-link"></td>
          <td class="blank c-act"></td>
        </tr></tfoot>
      </table>
    </div>
  </section>
  <?php endforeach; ?>
<?php endif; ?>
<?php if ($loan): ?>
<p class="help">Lama pinjaman = jumlah hari sejak tanggal setoran sampai hari ini (setoran 1 Nov, dibuka 4 Nov = 3 hari) dan bertambah otomatis setiap hari; bila sudah lunas, berhenti di tanggal pelunasan. Rekening penerima = rekening perusahaan yang menerima setoran direksi (hanya informasi). Sisa = nominal − total pembayaran yang dicatat lewat menu Transaksi (Mutasi Keluar). Hutang tidak memengaruhi saldo, laporan, atau proyeksi.</p>
<?php else: ?>
<p class="help">Sisa = nominal − total pembayaran yang dicatat lewat menu Transaksi (Mutasi Keluar; dihitung server). Pembayaran sebagian tidak dianggap lunas. “Terlambat” = masih ada sisa dan lewat tanggal jatuh tempo; hutang tanpa tanggal jatuh tempo tidak pernah ditandai terlambat. Hutang tidak memengaruhi saldo, laporan, atau proyeksi.</p>
<?php endif; ?>
