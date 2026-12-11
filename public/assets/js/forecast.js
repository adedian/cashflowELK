(function () {
  'use strict';
  var H = window.ELK;
  var res = document.getElementById('fcResults');
  var form = document.getElementById('fcFilter');
  var seq = 0;

  function get(q, notify) {
    var n = ++seq;
    return fetch(H.url('/forecast') + '?' + q + (q ? '&' : '') + 'partial=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.text() : null; })
      .then(function (html) {
        if (html === null || n !== seq) { return; }   // abaikan respons usang (filter berubah lagi)
        res.innerHTML = html;
        res.setAttribute('data-query', q);
        if (!notify) { return; }
        H.toast('Proyeksi diperbarui.', 'info', 2500);
      })
      .catch(function () { /* coba lagi pada perubahan berikutnya */ });
  }

  // filter: perubahan langsung memperbarui daftar (tanpa muat ulang halaman); tanpa JS tetap bisa lewat tombol Terapkan
  function queryOf() {
    var p = new URLSearchParams();
    Array.prototype.forEach.call(form.elements, function (el) {
      if (el.name && (el.value !== '' || el.name === 'from' || el.name === 'to') && el.type !== 'submit') { p.append(el.name, el.value); }   // from/to kosong tetap dikirim = semua tanggal (bukan periode bawaan)
    });
    return p.toString();
  }
  function apply() {
    var q = queryOf();
    if (window.history && history.replaceState) { history.replaceState(null, '', H.url('/forecast') + (q ? '?' + q : '')); }
    get(q, false);
  }
  if (form && res) {
    form.addEventListener('submit', function (ev) { ev.preventDefault(); apply(); });
    ['from', 'to', 'kategori', 'jenis', 'status'].forEach(function (n) {
      if (form.elements[n]) { form.elements[n].addEventListener('change', apply); }
    });
    if (form.elements.q) { form.elements.q.addEventListener('input', H.debounce(apply, 300)); }
  }

  if (res && H.live) {
    // proyeksi bergantung pada saldo bank (transaksi) dan item proyeksi
    H.live.on(['forecast', 'transactions'], function () {
      get(res.getAttribute('data-query') || '', true);
    });
  }
})();
