/* Pemilih bulan ala kalender untuk daftar yang dikelompokkan per bulan (Piutang Usaha, Hutang, Pembelian).
   Kepala popup = tahun (‹ 2026 ›): klik tahunnya memilih / mengosongkan semua bulan tahun itu; isi = Jan–Des dengan tanda centang.
   Hanya bulan tercentang yang tampil (<section class="m-sec" id="m-YYYY-MM">; "Tanpa tanggal" = m-none). Awalnya semua bulan tampil.
   Keadaan disimpan di sini (bukan di DOM) supaya bertahan saat daftar dimuat ulang otomatis — halaman memanggil ELKYm.apply() setelah mengganti isi daftar. */
(function () {
  'use strict';
  var hiddenYm = {};     // kunci ("2026-11" | "none") -> true bila disembunyikan
  var curYear = null;    // tahun yang sedang ditampilkan di popup
  var isOpen = false;
  var NAMES = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  function bar() { return document.getElementById('ymBar'); }
  function years(b) { return (b.getAttribute('data-years') || '').split(',').filter(Boolean); }
  function enabledKeys(b) {
    return Array.prototype.map.call(b.querySelectorAll('.ym-m[data-ym]:not(:disabled)'), function (x) { return x.getAttribute('data-ym'); });
  }
  function label(key) { return key === 'none' ? 'Tanpa tanggal' : NAMES[parseInt(key.slice(5), 10) - 1] + ' ' + key.slice(0, 4); }

  function apply() {
    var b = bar();
    if (!b) return;
    Array.prototype.forEach.call(document.querySelectorAll('.m-sec'), function (sec) { sec.hidden = !!hiddenYm[sec.id.replace(/^m-/, '')]; });
    Array.prototype.forEach.call(b.querySelectorAll('.ym-m[data-ym]'), function (x) { x.setAttribute('aria-pressed', hiddenYm[x.getAttribute('data-ym')] ? 'false' : 'true'); });
    var ys = years(b);
    if (curYear === null || ys.indexOf(curYear) === -1) curYear = ys[ys.length - 1] || null;
    Array.prototype.forEach.call(b.querySelectorAll('.ym-months'), function (p) { p.hidden = p.getAttribute('data-year') !== curYear; });
    var yb = b.querySelector('[data-ym-year]'), idx = ys.indexOf(curYear);
    if (yb) yb.textContent = curYear || '';
    var prev = b.querySelector('[data-ym-nav="-1"]'), next = b.querySelector('[data-ym-nav="1"]');
    if (prev) prev.disabled = idx <= 0;
    if (next) next.disabled = idx === -1 || idx >= ys.length - 1;
    // ringkasan pada tombol
    var keys = enabledKeys(b), shown = keys.filter(function (k) { return !hiddenYm[k]; });
    var sum = b.querySelector('.ym-summary');
    if (sum) sum.textContent = shown.length === keys.length ? 'Semua bulan' : shown.length === 0 ? 'Tidak ada bulan' : shown.length === 1 ? label(shown[0]) : shown.length + ' bulan dipilih';
    var btn = b.querySelector('.ym-btn');
    if (btn) { btn.classList.toggle('part', shown.length !== keys.length); btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false'); }
    var pop = b.querySelector('.ym-pop');
    if (pop) pop.hidden = !isOpen;
  }
  function setOpen(v) { isOpen = v; apply(); }

  document.addEventListener('click', function (ev) {
    var t = ev.target, b = bar();
    if (!b || !t.closest) return;
    var el;
    if (t.closest('.ym-btn')) { setOpen(!isOpen); return; }
    if ((el = t.closest('[data-ym-nav]'))) {
      var ys = years(b), i = ys.indexOf(curYear) + parseInt(el.getAttribute('data-ym-nav'), 10);
      if (i >= 0 && i < ys.length) { curYear = ys[i]; apply(); }
      return;
    }
    if (t.closest('[data-ym-year]')) {   // klik tahun: semua bulan tahun ini tampil; bila sudah semua, kosongkan
      var ks = Array.prototype.map.call(b.querySelectorAll('.ym-months[data-year="' + curYear + '"] .ym-m:not(:disabled)'), function (x) { return x.getAttribute('data-ym'); });
      var allOn = ks.every(function (k) { return !hiddenYm[k]; });
      ks.forEach(function (k) { if (allOn) hiddenYm[k] = true; else delete hiddenYm[k]; });
      apply();
      return;
    }
    if ((el = t.closest('.ym-m'))) {
      if (el.disabled) return;
      var k = el.getAttribute('data-ym');
      if (hiddenYm[k]) delete hiddenYm[k]; else hiddenYm[k] = true;
      apply();
      return;
    }
    if (t.closest('[data-ym-allbtn]')) { hiddenYm = {}; apply(); return; }
    if (t.closest('[data-ym-now]')) {
      var d = new Date(), key = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
      var keys = enabledKeys(b);
      if (keys.indexOf(key) === -1) return;   // bulan ini tidak punya data
      hiddenYm = {};
      keys.forEach(function (x) { if (x !== key) hiddenYm[x] = true; });
      curYear = key.slice(0, 4);
      apply();
      return;
    }
    if (isOpen && !t.closest('.ym-pop')) setOpen(false);
  });
  document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape' && isOpen) setOpen(false); });
  apply();
  /* Bulan yang sedang dipilih (tampil) di daftar: {shown: ["2026-01", ...], total: jumlah bulan bertanggal pada daftar}. Dipakai "Tutup bulan". */
  function selected() {
    var all = Array.prototype.filter.call(document.querySelectorAll('.m-sec'), function (s) { return /^m-\d{4}-\d{2}$/.test(s.id); });
    return {
      shown: all.filter(function (s) { return !s.hidden; }).map(function (s) { return s.id.slice(2); }),
      total: all.length
    };
  }
  window.ELKYm = { apply: apply, selected: selected };
})();
