(function () {
  'use strict';
  var H = window.ELK;

  /* --- daftar: muat ulang hasil (tanpa reload halaman) saat data transaksi berubah di sesi lain --- */
  var res = document.getElementById('txResults');

  /* --- daftar: centang transaksi untuk Cetak Detail (bukti BK/BM). Pilihan bertahan antar halaman/filter selama tab terbuka. --- */
  var SEL_KEY = 'cf_tx_sel', SEL_KEYS = 'cf_tx_selkeys', SEL_MAX = 200;
  var sel = [], vkeys = {};   // vkeys: id transaksi -> kunci kelompok (nomor bukti|rekening|pihak) untuk transaksi terpilih
  try { var j = JSON.parse(window.sessionStorage.getItem(SEL_KEY) || '[]'); if (Array.isArray(j)) sel = j.map(String); } catch (x) { /* sessionStorage tidak tersedia: pilihan hanya di memori */ }
  try { var jk = JSON.parse(window.sessionStorage.getItem(SEL_KEYS) || '{}'); if (jk && typeof jk === 'object') vkeys = jk; } catch (x) { /* abaikan */ }
  function saveSel() { try { window.sessionStorage.setItem(SEL_KEY, JSON.stringify(sel)); window.sessionStorage.setItem(SEL_KEYS, JSON.stringify(vkeys)); } catch (x) { /* abaikan */ } }
  function applySel() {
    if (!res) return;
    var boxes = res.querySelectorAll('.tx-sel:not(:disabled)');
    Array.prototype.forEach.call(boxes, function (b) { b.checked = sel.indexOf(b.value) !== -1; });
    var all = res.querySelector('#txSelAll');
    if (all) {
      var on = Array.prototype.filter.call(boxes, function (b) { return b.checked; }).length;
      all.checked = boxes.length > 0 && on === boxes.length;
      all.indeterminate = on > 0 && on < boxes.length;
    }
    // nomor bukti yang sama = satu bukti (satu lembar cetak): hitung per kelompok
    var groups = {};
    sel.forEach(function (id) { groups[vkeys[id] || ('id:' + id)] = 1; });
    var n = Object.keys(groups).length;
    var cnt = res.querySelector('#txSelCount'), btn = res.querySelector('#txPrintSel'), clr = res.querySelector('#txSelClear');
    if (cnt) cnt.textContent = n ? n + ' bukti dipilih' : '';
    if (clr) clr.hidden = !sel.length;
    if (btn) {
      btn.disabled = !sel.length;
      btn.setAttribute('data-export-query', 'ids=' + sel.join(','));
    }
  }
  function toggleId(id, on) {
    var i = sel.indexOf(id);
    if (on && i === -1) {
      if (sel.length >= SEL_MAX) { H.toast('Maksimal ' + SEL_MAX + ' bukti sekali cetak.', 'warn', 3500); return false; }
      sel.push(id);
    }
    if (!on && i !== -1) { sel.splice(i, 1); delete vkeys[id]; }
    return true;
  }
  // centang satu = semua transaksi sekelompok (nomor bukti + rekening + pihak sama) ikut tercentang / terlepas; server juga menggabungkan
  // anggota kelompok yang berada di halaman lain saat mencetak
  function toggleGroup(box, on) {
    var vk = box.getAttribute('data-vkey');
    var ids = [box.value];
    if (vk) {
      Array.prototype.forEach.call(res.querySelectorAll('.tx-sel:not(:disabled)'), function (b) { if (b.getAttribute('data-vkey') === vk && ids.indexOf(b.value) === -1) ids.push(b.value); });
      Object.keys(vkeys).forEach(function (id) { if (vkeys[id] === vk && ids.indexOf(id) === -1) ids.push(id); });
    }
    var ok = true;
    ids.forEach(function (id) {
      if (!toggleId(id, on)) { ok = false; return; }
      if (on && vk) vkeys[id] = vk;
    });
    return ok;
  }
  if (res) {
    res.addEventListener('change', function (e) {
      var t = e.target;
      if (t.classList.contains('tx-sel')) {
        if (!toggleGroup(t, t.checked)) t.checked = false;
      } else if (t.id === 'txSelAll') {
        Array.prototype.forEach.call(res.querySelectorAll('.tx-sel:not(:disabled)'), function (b) { toggleGroup(b, t.checked); });
      } else return;
      saveSel(); applySel();
    });
    res.addEventListener('click', function (e) {
      if (e.target.id === 'txSelClear') { sel = []; vkeys = {}; saveSel(); applySel(); }
    });
    applySel();
  }

  if (res && H.live) {
    var busy = false;
    H.live.on(['transactions', 'master'], function () {
      if (busy) return;
      busy = true;
      var q = res.getAttribute('data-query') || '';
      fetch(H.url('/transactions') + '?' + q + (q ? '&' : '') + 'partial=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { if (r.status === 401) { window.location.href = H.url('/login'); return null; } return r.ok ? r.text() : null; })
        .then(function (html) {
          if (html !== null) { res.innerHTML = html; applySel(); H.toast('Data transaksi diperbarui.', 'info', 2500); }
        })
        .catch(function () { /* koneksi terputus: coba lagi pada deteksi perubahan berikutnya */ })
        .then(function () { busy = false; });
    });
  }

  /* --- filter: kirim otomatis saat dropdown berubah --- */
  var ff = document.getElementById('txFilter');
  if (ff) {
    ['account', 'dir', 'party', 'category', 'project'].forEach(function (n) {
      var el = ff.elements[n]; if (el) el.addEventListener('change', function () { ff.submit(); });
    });
    /* "Tutup bulan": cookie cf_tutup_bulan=1 -> server memaksa periode 1 bulan berjalan s.d. hari ini (bertahan walau aplikasi ditutup,
       sampai centang dihilangkan). Saat dilepas, isian Dari/Sampai dikosongkan agar tidak menyisakan periode bulan itu. */
    var tb = document.getElementById('tutupBulan');
    if (tb) {
      tb.addEventListener('change', function () {
        var path = '/';
        try { path = new URL(H.url('/'), window.location.href).pathname; } catch (x) { /* pakai akar */ }
        document.cookie = 'cf_tutup_bulan=' + (tb.checked ? '1' : '') + '; path=' + path + '; max-age=' + (tb.checked ? 60 * 60 * 24 * 400 : 0) + '; SameSite=Lax';
        if (!tb.checked) { ['from', 'to'].forEach(function (n) { if (ff.elements[n]) { ff.elements[n].value = ''; ff.elements[n].readOnly = false; } }); }
        ff.submit();
      });
    }
  }

  /* --- formulir: uraian banyak baris (uraian + jumlah), total otomatis. Server memvalidasi ulang. --- */
  var num = function (v) { v = String(v || '').replace(/Rp|\s/g, ''); if (/^-?\d{1,3}(\.\d{3})+(,\d+)?$/.test(v)) v = v.replace(/\./g, '').replace(',', '.'); else v = v.replace(',', '.'); var f = parseFloat(v); return isNaN(f) ? null : f; };
  var onLinesChange = null;       // diisi blok No. Invoice/PO (cek sisa terhadap total)
  var refreshLines = function () {};   // diisi saat baris uraian ada: hitung ulang total (dipanggil setelah isian otomatis)
  var lineBox = document.getElementById('lineRows');
  function totalNum() {
    var t = 0;
    if (lineBox) Array.prototype.forEach.call(lineBox.querySelectorAll('.line-amt'), function (i) { var n = num(i.value); if (n !== null) t += n; });
    return Math.round(t * 100) / 100;
  }
  if (lineBox) {
    var totalEl = document.getElementById('txTotal');
    var addBtn = document.getElementById('lineAdd');
    var tpl = document.getElementById('lineTpl');
    var max = parseInt(document.getElementById('lines').getAttribute('data-max'), 10) || 30;
    var refresh = function () {
      var rows = lineBox.querySelectorAll('.line-row');
      // id lama (description/amount) selalu menempel pada baris pertama: dipakai label, isian otomatis dari No. Invoice/PO
      Array.prototype.forEach.call(rows, function (r, i) {
        var d = r.querySelector('.line-desc'), a = r.querySelector('.line-amt');
        if (i === 0) { d.id = 'description'; a.id = 'amount'; } else { d.removeAttribute('id'); a.removeAttribute('id'); }
      });
      if (totalEl) { var t = totalNum(); totalEl.value = t.toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 }); totalEl.classList.toggle('neg', t < 0); }
      if (addBtn) addBtn.disabled = rows.length >= max;
      if (onLinesChange) onLinesChange();
    };
    lineBox.addEventListener('input', function (e) {
      if (e.target.dataset && e.target.dataset.auto) delete e.target.dataset.auto;   // ketikan pengguna menggantikan isian otomatis
      if (e.target.classList.contains('line-amt')) refresh();
    });
    lineBox.addEventListener('focusout', function (e) {
      var amt = e.target;
      if (!amt.classList || !amt.classList.contains('line-amt')) return;
      var s = amt.value.trim().replace(/Rp|\s/g, '');
      if (/^-?\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(s)) return;      // sudah format Indonesia
      if (/^-?\d+(\.\d{1,2})?$/.test(s)) {
        var neg = s[0] === '-'; if (neg) s = s.slice(1);
        var p = s.split('.'); var i = p[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        amt.value = (neg ? '-' : '') + i + (p[1] ? ',' + p[1] : '');
      }
      refresh();
    });
    lineBox.addEventListener('click', function (e) {
      var del = e.target.closest ? e.target.closest('[data-line-del]') : null;
      if (!del) return;
      var row = del.closest('.line-row');
      if (lineBox.querySelectorAll('.line-row').length > 1) { row.parentNode.removeChild(row); }
      else {
        Array.prototype.forEach.call(row.querySelectorAll('input'), function (i) { i.value = ''; delete i.dataset.auto; });
        Array.prototype.forEach.call(row.querySelectorAll('select'), function (s) { s.value = ''; s.dispatchEvent(new Event('change', { bubbles: true })); });
      }
      refresh();
    });
    if (addBtn && tpl) addBtn.addEventListener('click', function () {
      if (lineBox.querySelectorAll('.line-row').length >= max) return;
      lineBox.appendChild(tpl.content.cloneNode(true));
      if (window.ELKCombo) window.ELKCombo.scan(lineBox.lastElementChild);   // dropdown kategori/proyek baris baru = kotak pencarian juga
      refresh();
      var rows = lineBox.querySelectorAll('.line-row');
      rows[rows.length - 1].querySelector('.line-desc').focus();
    });
    // kategori baru (Tambah cepat di salah satu baris): letakkan di kelompok jenisnya dan sediakan juga di baris lain + templat baris baru
    var placeCat = function (s, value, name, label) {   // pastikan opsi ada di s dan berada di kelompok jenisnya
      if (!s) return;
      var opt = Array.prototype.filter.call(s.options, function (o) { return o.value === value; })[0] || new Option(name, value);
      var g = Array.prototype.filter.call(s.querySelectorAll('optgroup'), function (x) { return x.label === label; })[0];
      if (!g) { g = document.createElement('optgroup'); g.label = label; s.appendChild(g); }
      if (opt.parentNode !== g) g.appendChild(opt);
    };
    lineBox.addEventListener('combo:created', function (e) {
      var src = e.target, d = e.detail;
      if (!src || !src.classList || !src.classList.contains('line-cat') || !d || !d.data) return;
      var label = d.data.kind_label || 'Lainnya';
      Array.prototype.forEach.call(lineBox.querySelectorAll('.line-cat'), function (s) { placeCat(s, d.value, d.name, label); });
      if (tpl) placeCat(tpl.content.querySelector('.line-cat'), d.value, d.name, label);
    });
    refreshLines = refresh;
    refresh();
  }

  /* --- formulir: No. Invoice/PO (dropdown dinamis) — isi otomatis & ganti jenis transaksi --- */
  var refBox = document.getElementById('ref_combo');
  if (refBox) {
    var hint = document.getElementById('refHint');
    // description/amount = baris uraian pertama (id-nya selalu menempel di baris pertama; dicari saat dipakai)
    var fld = { counterparty: document.getElementById('counterparty'), account: document.getElementById('account_id'),
      get description() { return document.getElementById('description'); }, get amount() { return document.getElementById('amount'); } };
    var picked = null;
    (function () { var n = fld.counterparty; if (n) { n.addEventListener('input', function () { delete n.dataset.auto; }); n.addEventListener('change', function () { delete n.dataset.auto; }); } })();
    if (fld.account) fld.account.addEventListener('change', function () { delete fld.account.dataset.auto; });
    var fmt = function (n) { return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 2 }); };
    function setHint(text, warn) { if (!hint) return; hint.hidden = !text; hint.textContent = text || ''; hint.classList.toggle('warn', !!warn); }
    function checkAmount() {
      if (!picked || !lineBox) return;
      var a = totalNum(), rem = parseFloat(picked.remaining);
      var base = 'Sisa ' + picked.remaining_fmt + ' dari ' + picked.amount_fmt + '. Isi nominal sesuai yang benar-benar ' + (picked.direction === 'out' ? 'dibayar' : 'diterima') + ' (boleh sebagian).';
      if (a > rem + 0.004) setHint('Nominal ' + fmt(a) + ' melebihi sisa ' + picked.remaining_fmt + ' — akan ditolak saat disimpan.', true);
      else setHint(base, false);
    }
    function setVal(n, val) {
      if (n.tagName === 'SELECT') {
        var has = false;
        Array.prototype.forEach.call(n.options, function (o) { if (o.value.toLowerCase() === String(val).toLowerCase()) { n.value = o.value; has = true; } });
        if (!has) { n.appendChild(new Option(val, val)); n.value = val; }
        n.dispatchEvent(new Event('change', { bubbles: true }));
      } else { n.value = val; }
    }
    function fill(n, val) { if (!n || val == null || val === '') return; if (n.value.trim() === '' || n.dataset.auto === '1') { setVal(n, val); n.dataset.auto = '1'; } }
    function unfill() { ['counterparty', 'description', 'amount', 'account'].forEach(function (k) { var n = fld[k]; if (n && n.dataset.auto === '1') { if (n.tagName === 'SELECT') { n.value = ''; n.dispatchEvent(new Event('change', { bubbles: true })); } else { n.value = ''; } delete n.dataset.auto; } }); }
    document.addEventListener('combo:pick', function (e) {
      if (e.target !== refBox) return;
      var it = e.detail;
      unfill();
      picked = it;
      if (!it) { setHint('', false); refreshLines(); return; }
      fill(fld.counterparty, it.party, 'counterparty');
      var d = it.group === 'Hutang' ? 'Pembayaran hutang ' + (it.party || '') + (it.description ? ' — ' + it.description : '') : it.group === 'Piutang' ? 'Penerimaan piutang ' + (it.party || '') + (it.ref_no ? ' — ' + it.ref_no : '') : (it.title || '');
      fill(fld.description, d.slice(0, 500), 'description');
      fill(fld.amount, it.remaining_fmt.replace(/^Rp\s*/, ''), 'amount');
      if (it.account_id) fill(fld.account, String(it.account_id), 'account');
      refreshLines();   // total + cek sisa (checkAmount dipanggil lewat onLinesChange)
      checkAmount();
    });
    onLinesChange = checkAmount;
    // nilai awal (form ubah / tombol Bayar·Terima·Realisasikan): tampilkan info sisa tanpa mengubah isian
    try { var init = JSON.parse(refBox.getAttribute('data-selected') || 'null'); if (init) { picked = init; checkAmount(); } } catch (x) { /* abaikan */ }
    // ganti jenis transaksi: referensi lama tidak lagi sesuai -> kosongkan, daftar dimuat ulang dari sumber yang relevan
    Array.prototype.forEach.call(document.querySelectorAll('input[name="direction"]'), function (r) {
      r.addEventListener('change', function () {
        if (refBox.comboApi && refBox.comboApi.value()) {
          refBox.comboApi.clear();
          setHint('Jenis transaksi diubah — referensi sebelumnya dikosongkan. Pilih ulang sesuai jenis yang baru.', true);
        }
        if (refBox.comboApi) refBox.comboApi.reload();
      });
    });
  }
  /* --- Kode bukti otomatis (formulir tambah): usulan nomor berikutnya menurut rekening + tanggal + jenis; tidak menimpa ketikan pengguna --- */
  (function () {
    var code = document.getElementById('voucher_code');
    if (!code || !code.hasAttribute('data-autocode')) return;
    var acc = document.getElementById('account_id'), dt = document.getElementById('tx_date');
    var dirs = document.querySelectorAll('input[name="direction"]');
    var suggested = code.value;   // nilai yang kita isi sendiri; ketikan pengguna menggantinya = berhenti menimpa
    var seq = 0;
    function dirVal() { var r = document.querySelector('input[name="direction"]:checked'); return r ? r.value : ''; }
    function ask() {
      if (code.value !== '' && code.value !== suggested) return;   // sudah diketik / dipilih pengguna
      var d = dirVal();
      if (!acc || !acc.value || !dt || !dt.value || !d) return;
      var my = ++seq;
      H.api('/api/voucher-next?account=' + encodeURIComponent(acc.value) + '&date=' + encodeURIComponent(dt.value) + '&dir=' + d).then(function (j) {
        if (my !== seq || !j || !j.ok) return;
        if (code.value !== '' && code.value !== suggested) return;
        suggested = j.code || ''; code.value = suggested;
      });
    }
    if (acc) acc.addEventListener('change', ask);
    if (dt) { dt.addEventListener('change', ask); dt.addEventListener('input', ask); }
    Array.prototype.forEach.call(dirs, function (r) { r.addEventListener('change', ask); });
    ask();
  })();
  /* --- Pihak = rekening internal: beri tahu bahwa mutasi lawannya otomatis tercatat di rekening itu. --- */
  (function () {
    var party = document.getElementById('counterparty'), acct = document.getElementById('account_id'), box = document.getElementById('mirrorHint');
    if (!party || !box) return;
    var map = {}; try { map = JSON.parse(box.getAttribute('data-map') || '{}') || {}; } catch (e) { map = {}; }
    var dirs = document.querySelectorAll('input[name=direction]');
    var render = function () {
      var target = map[String(party.value || '').trim().toLowerCase()];
      var from = acct && acct.selectedIndex >= 0 ? acct.options[acct.selectedIndex].text : '';
      if (!target) { box.hidden = true; box.textContent = ''; return; }
      var d = document.querySelector('input[name=direction]:checked');
      var what = d && d.value === 'in' ? 'keluar' : (d ? 'masuk' : 'berlawanan');
      box.hidden = false;
      box.textContent = 'Pihak ini adalah rekening ' + target + '. Saat disimpan, mutasi ' + what + ' otomatis tercatat di ' + target
        + (from && acct.value ? ' (lawan dari ' + from + ')' : '') + ' — tidak perlu diinput manual di sana.';
    };
    party.addEventListener('change', render);
    if (acct) acct.addEventListener('change', render);
    Array.prototype.forEach.call(dirs, function (r) { r.addEventListener('change', render); });
    render();
  })();
  /* --- Pihak ↔ Bank/rekening pihak saling terhubung: memilih Pihak mengisi rekening miliknya (rekening pertama bila beberapa);
         memilih rekening mengisi Pihak pemiliknya. Pemilik rekening dibaca dari data-party pada opsi (master Rekening Lawan). --- */
  (function () {
    var party = document.getElementById('counterparty'), bank = document.getElementById('counterparty_detail');
    if (!party || !bank) return;
    var syncing = false;
    var low = function (s) { return String(s || '').trim().toLowerCase(); };
    var ownerOf = function (label) {
      var o = Array.prototype.filter.call(bank.options, function (x) { return x.value === label; })[0];
      return o ? (o.dataset.party || '') : '';
    };
    var accountsOf = function (name) {
      return Array.prototype.filter.call(bank.options, function (x) { return x.value !== '' && low(x.dataset.party) === low(name); });
    };
    var change = function (sel, val) {   // setel nilai (tambah opsinya bila belum ada) lalu beri tahu combo.js lewat event change
      syncing = true;
      try {
        if (val !== '' && !Array.prototype.some.call(sel.options, function (o) { return o.value === val; })) sel.appendChild(new Option(val, val));
        sel.value = val; delete sel.dataset.auto;
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      } finally { syncing = false; }
    };
    party.addEventListener('change', function () {
      if (syncing) return;
      var p = party.value, accs = p ? accountsOf(p) : [], cur = bank.value, curOwner = ownerOf(cur);
      if (accs.length) {
        if (!accs.some(function (o) { return o.value === cur; })) change(bank, accs[0].value);
      } else if (cur !== '' && curOwner !== '' && low(curOwner) !== low(p)) {
        change(bank, '');   // rekening milik pihak lain tidak boleh tersisa di pihak yang baru
      }
    });
    bank.addEventListener('change', function () {
      if (syncing) return;
      var owner = ownerOf(bank.value);
      if (owner !== '' && low(owner) !== low(party.value)) {
        var prev = party.value;
        var canon = Array.prototype.filter.call(party.options, function (o) { return low(o.value) === low(owner); })[0];
        change(party, canon ? canon.value : owner);
        // Pihak yang sudah diisi diganti oleh pemilik rekening -> beri tahu (rekening salah pemilik sering baru ketahuan di sini)
        if (prev !== '' && H && H.toast) H.toast('Pihak berubah dari “' + prev + '” menjadi “' + (canon ? canon.value : owner) + '” karena rekening ini terdaftar atas pemilik itu. Salah? Perbaiki Pihak rekening di Master Data → Rekening Lawan.', 'warn', 7000);
      }
    });
  })();
})();
