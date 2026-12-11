/* "Tutup bulan" (Transaksi & Piutang): pengguna menentukan filter lebih dulu, lalu cukup mencentang Tutup bulan -> filter itu dikunci.
   Disimpan di cookie (nama di data-cookie), server memaksa daftar ke filter itu; bertahan walau aplikasi ditutup sampai centang dihilangkan.
   data-mode="months" (Piutang Usaha): bulan-bulan yang tercentang di filter Bulan -> "YYYY-MM,YYYY-MM,..." (harus ada bulan yang dipilih, bukan semua).
   data-mode="range"  (Transaksi): tanggal Dari & Sampai di Filter lanjutan -> "YYYY-MM-DD..YYYY-MM-DD". */
(function () {
  'use strict';
  var H = window.ELK;
  var box = document.getElementById('tutupBox'), tb = document.getElementById('tutupBulan');
  if (!box || !tb) return;
  var cookie = box.getAttribute('data-cookie'), mode = box.getAttribute('data-mode'), formId = box.getAttribute('data-form');

  function setCookie(val) {
    var path = '/';
    try { path = new URL(H.url('/'), window.location.href).pathname; } catch (x) { /* pakai akar */ }
    document.cookie = cookie + '=' + val + '; path=' + path + '; max-age=' + (val ? 60 * 60 * 24 * 400 : 0) + '; SameSite=Lax';
  }
  function reload() {
    var f = formId ? document.getElementById(formId) : null;
    if (f) {   // Transaksi: kosongkan Dari/Sampai filter agar server mengisi dari cookie, lalu kirim ulang
      ['from', 'to'].forEach(function (n) { if (f.elements[n]) { f.elements[n].value = ''; f.elements[n].readOnly = false; } });
      f.submit();
    } else { window.location.reload(); }
  }
  function warn(msg) { H.toast(msg, 'error', 4500); tb.checked = false; }

  function valueNow() {
    if (mode === 'months') {
      var sel = window.ELKYm && window.ELKYm.selected ? window.ELKYm.selected() : { shown: [], total: 0 };
      if (!sel.shown.length) { warn('Pilih dulu bulan yang mau ditutup di filter Bulan.'); return null; }
      if (sel.shown.length >= sel.total) { warn('Semua bulan sedang tampil. Pilih dulu bulan yang mau ditutup di filter Bulan, lalu centang Tutup bulan.'); return null; }
      return sel.shown.join(',');
    }
    var f = document.getElementById(formId);
    var a = f && f.elements.from ? f.elements.from.value : '', b = f && f.elements.to ? f.elements.to.value : '';
    if (!a || !b) {
      var d = f && f.querySelector('details'); if (d) d.open = true;
      warn('Isi dulu tanggal Dari dan Sampai di Filter lanjutan, lalu centang Tutup bulan.');
      return null;
    }
    if (a > b) { var t = a; a = b; b = t; }
    return a + '..' + b;
  }

  tb.addEventListener('change', function () {
    if (!tb.checked) { setCookie(''); reload(); return; }
    var v = valueNow();
    if (v === null) return;
    setCookie(v);
    reload();
  });
})();
