<?php /** @var array $rows @var array $tot @var string $q @var string $status @var string $kind @var bool $isAdmin @var int $page */ ?>
<section class="card">
  <form class="filters" method="get" action="<?= e(url('/invoices')) ?>" id="invFilter">
    <input type="hidden" name="kind" value="<?= e($kind) ?>">
    <div class="field grow"><label for="q">Cari</label><input class="input" type="search" id="q" name="q" data-suggest="search" data-scope="invoices" autocomplete="off" value="<?= e($q) ?>" placeholder="<?= $kind === 'lampu' ? 'Customer, no. surat jalan, kode bukti, info…' : 'Customer, proyek, no. invoice…' ?>" maxlength="100"></div>
    <div class="field"><label for="status">Status</label>
      <select class="input" id="status" name="status">
        <option value="">Semua</option>
        <option value="open" <?= $status === 'open' ? 'selected' : '' ?>>Masih ada sisa</option>
        <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Lunas</option>
        <option value="late" <?= $status === 'late' ? 'selected' : '' ?>>Lewat jatuh tempo</option>
        <?php if ($kind === 'lampu'): ?><option value="unknown" <?= $status === 'unknown' ? 'selected' : '' ?>>Perlu konfirmasi</option><?php endif; ?>
      </select></div>
    <?php if (!empty($isAdmin)): /* Tutup bulan: hanya Super Admin; cookie cf_tutup_piutang (tutup.js) */ ?>
    <?= \App\Core\View::partial('partials/tutup_bulan', ['tutupCookie' => 'cf_tutup_piutang', 'tutupMode' => 'months', 'tutupActive' => !empty($tutup),
        'tutupHint' => 'Tentukan dulu bulan di filter Bulan, lalu centang Tutup bulan: daftar dan kartu ringkasan terkunci pada bulan yang dipilih. Tetap aktif walau aplikasi ditutup, sampai centang dihilangkan. Hanya Super Admin.']) ?>
    <?php endif; ?>
    <div class="field" style="flex:0 0 auto;flex-direction:row;gap:8px">
      <button class="btn" type="submit" data-no-lock>Terapkan</button>
      <a class="btn btn-ghost" href="<?= e(url('/invoices?kind=' . $kind)) ?>">Reset</a>
    </div>
  </form>
</section>
<?php if (!empty($tutup)): ?>
<div class="alert alert-info mb-2" role="status"><b>Tutup bulan aktif:</b> hanya piutang bulan nota <b><?= e(count($tutup) > 6 ? count($tutup) . ' bulan (' . month_label($tutup[0]) . ' – ' . month_label($tutup[count($tutup) - 1]) . ')' : implode(', ', array_map('month_label', $tutup))) ?></b> yang ditampilkan. Hilangkan centang <b>Tutup bulan</b> untuk melihat semua bulan.</div>
<?php endif; ?>
<section id="invResults" data-query="<?= e(qs_merge(['kind' => $kind, 'q' => $q, 'status' => $status, 'page' => $page > 1 ? $page : null])) ?>">
  <?= \App\Core\View::partial('invoices/_list', get_defined_vars()) ?>
</section>
