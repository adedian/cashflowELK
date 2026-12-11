<?php /** Kotak centang "Tutup bulan": mengunci daftar pada filter yang sedang ditentukan pengguna. Diatur public/assets/js/tutup.js.
 * @var string $tutupCookie nama cookie @var string $tutupMode 'months' (bulan terpilih di filter Bulan) | 'range' (Dari/Sampai pada formulir filter) @var string $tutupForm id formulir filter ('range')
 * @var bool $tutupActive @var string $tutupHint */ ?>
<div class="field" style="flex:0 0 auto;justify-content:flex-end">
  <label class="check tutup-check" id="tutupBox" data-cookie="<?= e($tutupCookie) ?>" data-mode="<?= e($tutupMode) ?>" data-form="<?= e($tutupForm ?? '') ?>" title="<?= e($tutupHint ?? '') ?>"><input type="checkbox" id="tutupBulan" <?= !empty($tutupActive) ? 'checked' : '' ?>><b>Tutup bulan</b></label>
</div>
