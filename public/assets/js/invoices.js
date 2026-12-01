(function () {
  'use strict';
  var H = window.ELK;
  var res = document.getElementById('invResults');
  var f = document.getElementById('invFilter');
  if (f && f.elements.status) f.elements.status.addEventListener('change', function () { f.submit(); });
  /* Navigasi tabel: HANYA nama Customer (tautan) yang membuka detail; kolom lain tidak membuka apa pun. */
  if (res && H.live) {
    H.live.on(['invoices'], function () {
      var q = res.getAttribute('data-query') || '';
      fetch(H.url('/invoices') + '?' + q + (q ? '&' : '') + 'partial=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.text() : null; })
        .then(function (html) { if (html !== null) { res.innerHTML = html; if (window.ELKYm) window.ELKYm.apply(); H.toast('Daftar invoice diperbarui.', 'info', 2500); } })
        .catch(function () { /* coba lagi pada perubahan berikutnya */ });
    });
  }
})();
