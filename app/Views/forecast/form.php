<?php
/** @var array $t @var array $errors @var ?int $id @var bool $locked @var string[] $ownAccounts rekening kita @var string[] $partyAccounts rekening pihak (master) */
$dis = !empty($locked) ? ' disabled' : '';
$v = static fn(string $k, $d = '') => $t[$k] ?? $d;
$fe = static fn(string $k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
// Dropdown rekening (nilai tersimpan = nama rekening, sama seperti isian teks lama). Nilai lama yang tidak ada di master tetap ditampilkan sebagai pilihan.
$acctSelect = static function (string $name) use ($v, $ownAccounts, $partyAccounts): string {
    $cur = trim((string) $v($name));
    $opt = static fn(string $n) => '<option value="' . e($n) . '"' . ($n === $cur ? ' selected' : '') . '>' . e($n) . '</option>';
    $h = '<select class="input" id="' . $name . '" name="' . $name . '" data-combo data-combo-placeholder="Pilih atau ketik rekening…"><option value="">— pilih —</option>';
    if ($cur !== '' && !in_array($cur, $ownAccounts, true) && !in_array($cur, $partyAccounts, true)) {
        $h .= '<optgroup label="Isian sebelumnya">' . $opt($cur) . '</optgroup>';
    }
    if ($ownAccounts) { $h .= '<optgroup label="Rekening kita">' . implode('', array_map($opt, $ownAccounts)) . '</optgroup>'; }
    if ($partyAccounts) { $h .= '<optgroup label="Rekening pihak lain">' . implode('', array_map($opt, $partyAccounts)) . '</optgroup>'; }
    return $h . '</select>';
};
?>
<section class="card" style="max-width:820px">
  <?php if ($errors): ?><div class="alert alert-danger mb-2" role="alert">Periksa kembali isian yang ditandai.</div><?php endif; ?>
  <?php if (!empty($locked)): ?><div class="alert alert-info mb-2">Item ini tertaut ke Hutang/Piutang: <b>nominal, tanggal, bulan, dan jenis</b> diatur otomatis dari sana (nominal = sisa, tanggal = jatuh tempo) dan tidak dapat diubah di sini. Uraian, rekening, dan status aktif tetap dapat diubah.</div><?php endif; ?>
  <form method="post" action="<?= e($id ? url('/forecast/' . $id) : url('/forecast')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="period_month">Bulan proyeksi <span class="req">*</span></label><input class="input" type="month" id="period_month" name="period_month" value="<?= e($v('period_month')) ?>" required<?= $dis ?>><?= $fe('period_month') ?></div>
      <div class="field"><label for="expected_date">Perkiraan tanggal</label><input class="input" type="date" id="expected_date" name="expected_date" value="<?= e($v('expected_date')) ?>"<?= $dis ?>><?= $fe('expected_date') ?></div>
      <div class="field"><label>Jenis <span class="req">*</span></label>
        <div style="display:flex;gap:18px;height:44px;align-items:center">
          <label class="check"><input type="radio" name="direction" value="in" <?= $v('direction') === 'in' ? 'checked' : '' ?><?= $dis ?>>Penerimaan</label>
          <label class="check"><input type="radio" name="direction" value="out" <?= $v('direction') === 'out' ? 'checked' : '' ?><?= $dis ?>>Pengeluaran</label>
        </div><?= $fe('direction') ?></div>
      <div class="field"><label for="amount">Nominal (Rp) <span class="req">*</span></label><input class="input num" id="amount" name="amount" inputmode="decimal" value="<?= e($v('amount')) ?>" required<?= $dis ?>><?= $fe('amount') ?></div>
      <div class="field full"><label for="description">Uraian <span class="req">*</span></label><input class="input" id="description" name="description" maxlength="500" value="<?= e($v('description')) ?>" required><?= $fe('description') ?></div>
      <div class="field"><label for="account_hint">Rekening / sumber</label><?= $acctSelect('account_hint') ?><?= $fe('account_hint') ?></div>
      <div class="field" style="justify-content:flex-end"><label class="check"><input type="checkbox" name="is_active" value="1" <?= !empty($t['is_active']) ? 'checked' : '' ?>>Aktif (dihitung dalam proyeksi)</label></div>
    </div>
    <div class="mt-3" style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn" type="submit">Simpan</button><a class="btn btn-ghost" href="<?= e(url('/forecast')) ?>">Batal</a></div>
  </form>
</section>
