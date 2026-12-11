<?php
/** @var array $t @var array $errors @var ?int $id @var ?string $warn @var array $accounts @var array $categories @var array $projects @var array $counterpartyAccounts @var string $idem @var array $lineRows @var array $refInfos */  /* $t['pph_cut_rate'] = persentase Potongan PPh (kosong = tidak ada) */
$kinds = \App\Models\Lookup::KIND_LABEL;
$v = static fn(string $k, $d = '') => $t[$k] ?? $d;
$fe = static fn(string $k) => isset($errors[$k]) ? '<div class="err">' . e($errors[$k]) . '</div>' : '';
$action = $id ? url('/transactions/' . $id) : url('/transactions');
$auto = (!$id && $v('source_ref') && !$errors) ? ' data-auto="1"' : '';   // isian dari tombol Bayar/Terima/Realisasikan: ikut dikosongkan bila referensi diganti
// baris uraian: [{description, category_id, project_id, amount, source_ref}] — dari kiriman (saat galat), rincian tersimpan (ubah), atau satu baris (baru / tombol Bayar·Terima)
$lineRows = $lineRows ?: [['description' => '', 'category_id' => '', 'project_id' => '', 'amount' => '', 'source_ref' => '']];
$legacyLink = !empty($t['legacy_link']);   // bukti penerimaan Piutang historis: tidak dapat dihubungkan ke sumber lain
$lineTotal = '0.00';
foreach ($lineRows as $lr) {
    $pa = parse_amount($lr['amount'] ?? '', true);
    $lineTotal = $pa !== null ? bcadd($lineTotal, $pa, 2) : $lineTotal;
}
// Potongan PPh (opsional): persentase dari kiriman/ubah; nominalnya dihitung ulang server (TransactionService::pphCut), di sini hanya untuk tampilan awal
$cutRate = trim((string) ($t['pph_cut_rate'] ?? ''));
$cutOn = $cutRate !== '';
if ($cutOn) {
    [$cutLine] = \App\Services\TransactionService::pphCut(['pph_cut_rate' => $cutRate], $lineRows, $lineTotal);
    if ($cutLine) { $lineTotal = bcadd($lineTotal, (string) $cutLine['amount'], 2); }
}
// pilihan kategori (dikelompokkan menurut jenis) & proyek, dibuat sekali lalu dipakai tiap baris (nilai terpilih ditandai per baris)
$catHtml = '';
$curKind = null;
foreach ($categories as $c) {
    if ($curKind !== $c['kind']) {
        $catHtml .= ($curKind !== null ? '</optgroup>' : '') . '<optgroup label="' . e($kinds[$c['kind']] ?? $c['kind']) . '">';
        $curKind = $c['kind'];
    }
    $catHtml .= '<option value="' . (int) $c['id'] . '">' . e($c['name']) . '</option>';
}
$catHtml .= $curKind !== null ? '</optgroup>' : '';
$projHtml = '';
foreach ($projects as $p) {
    $projHtml .= '<option value="' . (int) $p['id'] . '">' . e($p['name']) . '</option>';
}
$renderLine = static function (array $r, bool $first, string $auto) use ($catHtml, $projHtml, $refInfos, $legacyLink, $id): string {
    $idD = $first ? ' id="description"' : '';
    $idA = $first ? ' id="amount"' : '';
    $cid = (int) ($r['category_id'] ?? 0);
    $pid = (int) ($r['project_id'] ?? 0);
    $cats = $cid > 0 ? str_replace('value="' . $cid . '">', 'value="' . $cid . '" selected>', $catHtml) : $catHtml;
    $projs = $pid > 0 ? str_replace('value="' . $pid . '">', 'value="' . $pid . '" selected>', $projHtml) : $projHtml;
    $ref = trim((string) ($r['source_ref'] ?? ''));
    $info = $ref !== '' ? ($refInfos[$ref] ?? null) : null;
    $refHtml = $legacyLink
        ? '<div class="line-pick line-pick-ref"><input type="hidden" name="line_ref[]" value=""><span class="help">—</span></div>'
        : '<div class="line-pick line-pick-ref"><div class="line-ref" data-combo-remote="/api/refs" data-dir-name="direction" data-party-field="counterparty" data-placeholder="Cari No. invoice / PO…" data-tx="' . ($id ? (int) $id : '') . '" data-selected="' . e($info ? json_encode($info, JSON_UNESCAPED_UNICODE) : 'null') . '">'
            . '<input type="hidden" class="combo-value" name="line_ref[]" value="' . e($ref) . '"></div></div>';
    return '<div class="line-row">'
        . '<input class="input line-desc" name="line_desc[]"' . $idD . ' maxlength="500" value="' . e((string) ($r['description'] ?? '')) . '" placeholder="Uraian" aria-label="Uraian"' . ($first ? $auto : '') . '>'
        . $refHtml
        . '<div class="line-pick line-pick-cat"><select class="input line-cat" name="line_cat[]" aria-label="Kategori" data-combo-placeholder="Kategori…" data-combo-create="/api/categories" data-combo-create-with="dir=input[name=direction]:checked"><option value="">— belum dikategorikan —</option>' . $cats . '</select></div>'
        . '<div class="line-pick line-pick-proj"><select class="input line-proj" name="line_proj[]" aria-label="Proyek" data-combo-placeholder="Proyek…" data-combo-create="/api/projects"><option value="">— tanpa proyek —</option>' . $projs . '</select></div>'
        . '<input class="input num line-amt" name="line_amount[]"' . $idA . ' type="text" inputmode="decimal" value="' . e((string) ($r['amount'] ?? '')) . '" placeholder="Jumlah (Rp)" aria-label="Jumlah (Rp)" autocomplete="off"' . ($first ? $auto : '') . '>'
        . '<button type="button" class="btn btn-ghost btn-sm btn-icon line-del" data-line-del title="Hapus baris" aria-label="Hapus baris"><svg class="i i-sm" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>'
        . '<div class="ref-hint line-hint" hidden aria-live="polite"></div>'
        . '</div>';
};
?>
<section class="card form-wide">
  <?php if (!empty($errors['_'])): ?><div class="alert alert-danger mb-2" role="alert"><?= e($errors['_']) ?></div><?php endif; ?>
  <?php if (!empty($warn)): ?><div class="alert alert-warn mb-2"><?= e($warn) ?></div><?php endif; ?>
  <?php if ($errors && empty($errors['_'])): ?><div class="alert alert-danger mb-2" role="alert">Periksa kembali isian yang ditandai.</div><?php endif; ?>

  <form method="post" action="<?= e($action) ?>" id="txForm" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="idem_key" value="<?= e($idem) ?>">
    <?php if ($id): ?><input type="hidden" name="row_version" value="<?= e($v('row_version')) ?>"><?php endif; ?>
    <div class="form-grid">
      <div class="field">
        <label for="account_id">Rekening <span class="req">*</span></label>
        <select class="input" id="account_id" name="account_id" data-combo required>
          <option value="">— pilih —</option>
          <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= (int) $v('account_id', 0) === (int) $a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?>
        </select><?= $fe('account_id') ?>
      </div>
      <div class="field">
        <label for="tx_date">Tanggal <span class="req">*</span></label>
        <input class="input" type="date" id="tx_date" name="tx_date" value="<?= e($v('tx_date')) ?>" required><?= $fe('tx_date') ?>
      </div>
      <div class="field">
        <label>Jenis <span class="req">*</span></label>
        <div style="display:flex;gap:18px;height:44px;align-items:center">
          <label class="check"><input type="radio" name="direction" value="in" <?= $v('direction') === 'in' ? 'checked' : '' ?>>Mutasi Masuk (debit)</label>
          <label class="check"><input type="radio" name="direction" value="out" <?= $v('direction') === 'out' ? 'checked' : '' ?>>Mutasi Keluar (kredit)</label>
        </div><?= $fe('direction') ?>
      </div>
      <div class="field">
        <label for="txTotal">Total nominal (Rp)</label>
        <input class="input num" type="text" id="txTotal" value="<?= e(money($lineTotal, false)) ?>" readonly tabindex="-1" aria-live="polite">
        <span class="help">Dihitung otomatis dari jumlah semua uraian di bawah.</span><?= $fe('amount') ?>
      </div>
      <div class="field">
        <label for="voucher_code">Kode bukti</label>
        <input class="input" id="voucher_code" name="voucher_code" maxlength="30" value="<?= e($v('voucher_code')) ?>" placeholder="otomatis, mis. BK 26/12/001"<?= !$id ? ' data-autocode="1"' : '' ?> autocomplete="off"><?= $fe('voucher_code') ?>
        <?php if (!$id): ?><span class="help">Terisi otomatis melanjutkan nomor yang sudah ada (menurut rekening, tanggal, dan jenis). Boleh diubah; bila dikosongkan, nomor otomatis diberikan saat disimpan.</span><?php endif; ?>
      </div>
      <div class="field">
        <label for="counterparty">Pihak (penerima/pembayar)</label>
        <?php $curParty = trim((string) $v('counterparty')); $partyNames = array_column($parties, 'name'); ?>
        <select class="input" id="counterparty" name="counterparty" data-combo data-combo-create="/api/parties" data-combo-placeholder="Ketik untuk mencari pihak…"<?= $auto ?>>
          <option value="">— pilih pihak —</option>
          <?php if ($curParty !== '' && !in_array(mb_strtolower($curParty), array_map('mb_strtolower', $partyNames), true)): ?><option value="<?= e($curParty) ?>" selected><?= e($curParty) ?> (belum di master)</option><?php endif; ?>
          <?php foreach ($partyNames as $pn): ?><option value="<?= e($pn) ?>" <?= mb_strtolower($pn) === mb_strtolower($curParty) ? 'selected' : '' ?>><?= e($pn) ?></option><?php endforeach; ?>
        </select><?= $fe('counterparty') ?>
        <div class="alert alert-info mt-1" id="mirrorHint" role="status" aria-live="polite" hidden data-map="<?= e(json_encode($mirrorMap ?? [], JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT)) ?>" style="margin-bottom:0"></div>
        <span class="help">Tidak ada di daftar? Ketik namanya lalu pilih “Tambah”. Daftar dikelola di <a href="<?= e(url('/master?tab=parties')) ?>">Master Data → Customer</a>.</span>
      </div>
      <div class="field full">
        <label for="description">Uraian <span class="req">*</span></label>
        <div class="lines" id="lines" data-max="<?= (int) \App\Services\TransactionService::MAX_LINES ?>">
          <div class="line-head" aria-hidden="true"><span>Uraian</span><span>No. Invoice / PO</span><span>Kategori</span><span>Proyek</span><span class="r">Jumlah (Rp)</span><span></span></div>
          <div id="lineRows">
            <?php foreach ($lineRows as $i => $lr): ?><?= $renderLine($lr, $i === 0, $auto) ?><?php endforeach; ?>
          </div>
          <template id="lineTpl"><?= $renderLine(['description' => '', 'category_id' => '', 'project_id' => '', 'amount' => '', 'source_ref' => ''], false, '') ?></template>
        </div>
        <?php /* Potongan PPh: baris uraian otomatis bernilai negatif = persentase × (Σ uraian ÷ 0,11); persentase dikirim sebagai pph_cut_rate (kosong/nonaktif = tanpa potongan), nominal dihitung ulang server */ ?>
        <div class="pph-cut-bar">
          <button type="button" class="btn btn-ghost btn-sm" id="lineAdd"><svg class="i i-sm"><use href="#i-plus"/></svg>Tambah uraian</button>
          <button type="button" class="btn btn-ghost btn-sm" id="pphCutBtn" aria-controls="pphCutBox"><svg class="i i-sm"><use href="#i-plus"/></svg>Tambah Potongan PPh</button>
          <div class="pph-cut" id="pphCutBox"<?= $cutOn ? '' : ' hidden' ?>>
            <label for="pph_cut_rate">Persentase PPh (%)</label>
            <input class="input num" id="pph_cut_rate" name="pph_cut_rate" type="text" inputmode="decimal" maxlength="7" value="<?= e($cutRate) ?>" placeholder="mis. 2" autocomplete="off"<?= $cutOn ? '' : ' disabled' ?>>
            <button type="button" class="btn btn-ghost btn-sm btn-icon" id="pphCutOff" title="Hapus potongan PPh" aria-label="Hapus potongan PPh"><svg class="i i-sm" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
          </div>
        </div><?= $fe('pph_cut_rate') ?>
        <div class="line-row line-pph" id="pphCutRow" hidden>
          <input class="input line-desc" id="pphCutDesc" readonly tabindex="-1" aria-label="Potongan PPh">
          <div class="line-pick line-pick-ref"><span class="help">otomatis</span></div>
          <div class="line-pick line-pick-cat"><input class="input" id="pphCutCat" readonly tabindex="-1" aria-label="Kategori potongan PPh"></div>
          <div class="line-pick line-pick-proj"><input class="input" id="pphCutProj" readonly tabindex="-1" aria-label="Proyek potongan PPh"></div>
          <input class="input num line-amt" id="pphCutAmt" readonly tabindex="-1" aria-label="Nominal potongan PPh">
          <button type="button" class="btn btn-ghost btn-sm btn-icon line-del" id="pphCutDel" title="Hapus potongan PPh" aria-label="Hapus potongan PPh"><svg class="i i-sm" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
          <div class="ref-hint line-hint" id="pphCutHint" aria-live="polite"></div>
        </div>
        <?php if ($legacyLink): ?>
          <div class="ref-hint mt-1">Transaksi ini tercatat sebagai bukti penerimaan <a href="<?= e(url('/invoices/' . (int) $t['legacy_link'])) ?>">Piutang #<?= (int) $t['legacy_link'] ?></a> (data historis), sehingga kolom No. Invoice / PO tidak dapat diubah. Lepaskan tautannya di halaman Piutang bila perlu.</div>
        <?php endif; ?>
        <span class="help">Setiap uraian punya No. Invoice / PO, kategori, proyek, dan jumlahnya sendiri (mis. tagihan dan potongan PPh). Jumlah boleh bernilai negatif untuk potongan: awali dengan tanda −. Total dijumlahkan otomatis; laporan per kategori dan per proyek dihitung dari tiap uraian. “Tambah Potongan PPh” menambah satu baris potongan otomatis (negatif) senilai persentase × (jumlah uraian ÷ 0,11); jumlah uraian lainnya tidak berubah.</span>
        <span class="help">No. Invoice / PO: pilihan mengikuti jenis transaksi — Mutasi Masuk → Piutang / Proyeksi penerimaan; Mutasi Keluar → Hutang / Proyeksi pengeluaran. Kosongkan bila tanpa referensi. Beberapa uraian boleh memilih referensi yang sama (jumlahnya dijumlahkan).</span>
        <?= $fe('items') ?><?= $fe('description') ?><?= $fe('category_id') ?><?= $fe('project_id') ?><?= $fe('source_ref') ?>
        <?php if (!empty($errors['_dup'])): ?><label class="check"><input type="checkbox" name="confirm_dup" value="1">Ini pembayaran terpisah — tetap catat</label><?php endif; ?>
        <?php $legacyRef = trim((string) $v('ref_no')); if ($legacyRef !== '' && $id && !array_filter($lineRows, static fn($lr) => trim((string) ($lr['source_ref'] ?? '')) !== '')): ?>
          <label class="check help"><input type="checkbox" name="ref_clear" value="1">Hapus teks No. referensi lama “<?= e($legacyRef) ?>” (bukan referensi terhubung)</label>
        <?php endif; ?>
      </div>
      <div class="field">
        <label for="counterparty_detail">Bank / rekening pihak <span class="help">(hanya terlihat Super Admin)</span></label>
        <select class="input" id="counterparty_detail" name="counterparty_detail" data-combo data-combo-create="/api/counterparties" data-combo-create-party="counterparty" data-combo-placeholder="Ketik untuk mencari rekening…">
          <option value="">— pilih rekening lawan —</option>
          <?php $curCp = trim((string) $v('counterparty_detail')); $cpLabels = array_column($counterpartyAccounts, 'label'); ?>
          <?php if ($curCp !== '' && !in_array($curCp, $cpLabels, true)): ?><option value="<?= e($curCp) ?>" selected><?= e($curCp) ?> (belum di master)</option><?php endif; ?>
          <?php /* data-party = pemilik rekening; transactions.js menautkan Pihak ↔ Bank/rekening lewat atribut ini */ ?>
          <?php foreach ($counterpartyAccounts as $ca): ?><option value="<?= e($ca['label']) ?>" data-party="<?= e((string) ($ca['party_name'] ?? '')) ?>" <?= $ca['label'] === $curCp ? 'selected' : '' ?>><?= e($ca['label']) ?></option><?php endforeach; ?>
        </select><?= $fe('counterparty_detail') ?>
        <span class="help">Terisi otomatis dari Pihak yang dipilih (dan sebaliknya). Tidak ada di daftar? Ketik <b>Bank + No. rekening</b> (mis. BCA 1234567890) lalu pilih “Tambah”; rekening baru ikut ke pihak yang dipilih. Daftar dikelola di <a href="<?= e(url('/master?tab=counterparties')) ?>">Master Data → Rekening Lawan</a>.</span>
      </div>
      <div class="field full">
        <label for="note">Catatan tambahan</label>
        <textarea class="input" id="note" name="note" maxlength="5000" rows="3"><?= e($v('note')) ?></textarea>
      </div>
    </div>
    <div class="field mt-3">
      <input type="hidden" name="incomplete" value="0">
      <label class="check"><input type="checkbox" name="incomplete" value="1" <?= !empty($v('incomplete')) && (string) $v('incomplete') !== '0' ? 'checked' : '' ?>><b>Data belum komplit</b></label>
      <span class="help">Centang bila data transaksi ini masih perlu dilengkapi (mis. invoice, kategori, atau rekening belum ada). Transaksi akan ditandai “Belum komplit” dan bisa difilter di daftar Transaksi. Bila datanya sudah lengkap, tidak perlu dicentang.</span>
    </div>
    <div class="mt-3" style="display:flex;gap:10px;flex-wrap:wrap">
      <button class="btn" type="submit">Simpan</button>
      <a class="btn btn-ghost" href="<?= e($id ? url('/transactions/' . $id) : url('/transactions')) ?>">Batal</a>
    </div>
  </form>
</section>
