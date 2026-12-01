/* Master Data > Rekening: kolom Limit hanya tampil untuk jenis "Loan"; "Bank HR" tidak memakai limit. */
(function () {
  'use strict';
  var kind = document.getElementById('ak');
  var field = document.getElementById('al-field');
  var input = document.getElementById('al');
  if (!kind || !field || !input) { return; }
  function sync() {
    var loan = kind.value === 'facility';
    field.classList.toggle('hidden', !loan);
    if (!loan) { input.value = ''; }
  }
  kind.addEventListener('change', sync);
  sync();
})();

/* Master Data: kotak cari di atas setiap daftar. Menyaring baris di sisi klien (semua baris sudah dimuat) berdasarkan teks sel,
   isi kolom input, dan pilihan dropdown yang terpilih; kolom aksi dan checkbox tidak ikut dicocokkan. Baris tabel selalu terbuka untuk diubah (tombol Simpan / Hapus di kolom Aksi), seperti HME. */
(function () {
  'use strict';
  function norm(s) { return String(s || '').toLowerCase().replace(/\s+/g, ' ').trim(); }
  function rowText(tr) {
    var parts = [];
    Array.prototype.forEach.call(tr.cells, function (td) {
      if (td.querySelector('[data-row-save], [data-open-modal]')) { return; }   // kolom aksi tidak ikut dicari
      var c = td.cloneNode(true);
      Array.prototype.forEach.call(c.querySelectorAll('select, form, input'), function (n) { n.remove(); });
      parts.push(c.textContent);
      Array.prototype.forEach.call(td.querySelectorAll('input, select'), function (el) {
        if (el.type === 'hidden' || el.type === 'checkbox' || el.type === 'radio') { return; }
        parts.push(el.tagName === 'SELECT' ? (el.selectedOptions[0] ? el.selectedOptions[0].text : '') : el.value);
      });
    });
    return norm(parts.join(' '));
  }
  Array.prototype.forEach.call(document.querySelectorAll('input[data-table-search]'), function (box) {
    var card = box.closest('.card');
    var table = card && card.querySelector('table.tbl');
    if (!table || !table.tBodies[0]) { return; }
    var count = card.querySelector('[data-table-count]');
    var body = table.tBodies[0];
    var rows = Array.prototype.filter.call(body.rows, function (tr) { return !tr.querySelector('td[colspan]'); });
    var none = document.createElement('tr');
    none.className = 'tbl-none hidden';
    none.innerHTML = '<td colspan="' + table.tHead.rows[0].cells.length + '" class="muted">Tidak ada data yang cocok.</td>';
    body.appendChild(none);
    function apply() {
      var words = norm(box.value).split(' ').filter(Boolean);
      var shown = 0;
      rows.forEach(function (tr) {
        var ok = true;
        if (words.length) { var t = rowText(tr); ok = words.every(function (w) { return t.indexOf(w) !== -1; }); }
        tr.classList.toggle('hidden', !ok);
        if (ok) { shown++; }
      });
      none.classList.toggle('hidden', shown > 0 || !rows.length);
      if (count) { count.textContent = words.length ? shown + ' dari ' + rows.length + ' data' : rows.length + ' data'; }
    }
    box.addEventListener('input', apply);
    box.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && box.value) { box.value = ''; apply(); ev.stopPropagation(); }
    });
    apply();
  });
})();
