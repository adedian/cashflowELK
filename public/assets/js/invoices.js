(function () {
  'use strict';
  var H = window.ELK;
  var res = document.getElementById('invResults');
  var f = document.getElementById('invFilter');
  if (f && f.elements.status) f.elements.status.addEventListener('change', function () { f.submit(); });
  document.addEventListener('click', function (ev) {
    var tr = ev.target.closest && ev.target.closest('tr[data-href]');
    if (!tr || ev.target.closest('a,button,form,input,select')) return;
    window.location.href = tr.getAttribute('data-href');
  });
  // Tombol "Ubah" per baris Piutang Proyek: No./tanggal Proforma Invoice & Faktur Pajak
  var dm = document.getElementById('docModal');
  if (dm) {
    var df = document.getElementById('docForm');
    document.addEventListener('click', function (ev) {
      var b = ev.target.closest && ev.target.closest('[data-doc-edit]');
      if (!b) return;
      ev.preventDefault();
      df.action = dm.getAttribute('data-action-base') + '/' + b.getAttribute('data-id') + '/docs';
      var qs = new URLSearchParams(res ? res.getAttribute('data-query') || '' : '');
      ['q', 'status', 'page'].forEach(function (k) { df.elements[k].value = qs.get(k) || ''; });
      document.getElementById('docTitle').textContent = 'Ubah · ' + b.getAttribute('data-title');
      df.elements.proforma_no.value = b.getAttribute('data-pno');
      df.elements.proforma_date.value = b.getAttribute('data-pdate');
      df.elements.tax_no.value = b.getAttribute('data-tno');
      df.elements.tax_date.value = b.getAttribute('data-tdate');
      H.openModal('docModal');
    });
    df.addEventListener('submit', function () { if (H.ym) H.ym.keep(); });
  }
  if (res && H.live) {
    H.live.on(['invoices'], function () {
      var q = res.getAttribute('data-query') || '';
      fetch(H.url('/invoices') + '?' + q + (q ? '&' : '') + 'partial=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.ok ? r.text() : null; })
        .then(function (html) { if (html !== null) { res.innerHTML = html; if (H.ym) H.ym.apply(); H.toast('Daftar invoice diperbarui.', 'info', 2500); } })
        .catch(function () { /* coba lagi pada perubahan berikutnya */ });
    });
  }
})();
