/* Dropdown saran untuk kolom pencarian: input[data-suggest="search"][data-scope="..."] menampilkan nilai yang sudah ada di database
   (pihak, supplier, customer, kode bukti, nomor, barang, dst.) langsung saat difokus/diklik, menyaring saat mengetik (ke /api/suggest),
   dan memilih saran langsung menjalankan pencarian. Boleh juga mengetik bebas lalu Enter. Panel posisi tetap (fixed), tanpa pustaka luar. */
(function () {
  'use strict';
  var H = window.ELK;
  var SEL = 'input[data-suggest="search"]';

  var panel = document.createElement('div');
  panel.className = 'sg-panel sg-search';
  panel.setAttribute('role', 'listbox');
  panel.hidden = true;
  document.body.appendChild(panel);

  var cur = null, items = [], active = -1, timer = 0, seq = 0, cache = {}, silent = false;
  var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };

  function place() {
    if (!cur) return;
    var r = cur.getBoundingClientRect();
    var below = window.innerHeight - r.bottom, h = Math.min(280, panel.scrollHeight || 280);
    var up = below < Math.min(h, 180) && r.top > below;
    var w = Math.max(r.width, 280);
    panel.style.minWidth = w + 'px';
    panel.style.maxWidth = Math.max(w, Math.min(520, window.innerWidth - 16)) + 'px';
    panel.style.left = Math.max(8, Math.min(r.left, window.innerWidth - w - 8)) + 'px';
    if (up) { panel.style.top = 'auto'; panel.style.bottom = (window.innerHeight - r.top + 4) + 'px'; }
    else { panel.style.bottom = 'auto'; panel.style.top = (r.bottom + 4) + 'px'; }
  }

  function hit(text, q) {
    if (!q) return esc(text);
    var i = text.toLowerCase().indexOf(q.toLowerCase());
    if (i < 0) return esc(text);
    return esc(text.slice(0, i)) + '<b class="sg-hit">' + esc(text.slice(i, i + q.length)) + '</b>' + esc(text.slice(i + q.length));
  }

  function render(list, q) {
    items = list;
    active = -1;
    if (!list.length) { close(); return; }
    panel.innerHTML = list.map(function (it, i) {
      return '<div class="sg-opt" role="option" data-i="' + i + '"><span class="sg-name">' + hit(it.v, q) + '</span><span class="sg-meta">' + esc(it.t) + '</span></div>';
    }).join('');
    panel.hidden = false;
    place();
  }

  function close() { panel.hidden = true; active = -1; items = []; }

  function fetchNow(input) {
    var scope = input.getAttribute('data-scope') || '';
    var q = input.value.trim();
    var key = scope + '|' + q.toLowerCase();
    if (cache[key]) { render(cache[key], q); return; }
    var my = ++seq;
    H.api('/api/suggest?scope=' + encodeURIComponent(scope) + '&q=' + encodeURIComponent(q)).then(function (d) {
      if (my !== seq || cur !== input) return;   // jawaban basi (sudah mengetik lagi / pindah kolom)
      var list = (d && d.ok && d.items) || [];
      cache[key] = list;
      render(list, q);
    }).catch(function () { if (my === seq) close(); });
  }

  function open(input) { cur = input; clearTimeout(timer); fetchNow(input); }

  function choose(i) {
    var it = items[i];
    if (!it || !cur) return;
    var input = cur, form = input.form;
    silent = true;
    input.value = it.v;
    silent = false;
    close();
    cur = null;
    if (form) { if (form.requestSubmit) form.requestSubmit(); else form.submit(); }   // langsung terapkan pencarian
  }

  function mark() {
    var opts = panel.querySelectorAll('.sg-opt');
    opts.forEach(function (o, i) { o.classList.toggle('on', i === active); });
    if (opts[active]) opts[active].scrollIntoView({ block: 'nearest' });
  }

  document.addEventListener('focusin', function (ev) { if (ev.target.matches && ev.target.matches(SEL) && !ev.target.readOnly) open(ev.target); });
  document.addEventListener('click', function (ev) {
    var t = ev.target;
    if (t.matches && t.matches(SEL)) { if (panel.hidden || cur !== t) open(t); return; }
    var opt = t.closest && t.closest('.sg-opt');
    if (opt && panel.contains(opt) && cur) { choose(parseInt(opt.getAttribute('data-i'), 10)); return; }
    if (!panel.contains(t)) { close(); cur = null; }
  });
  document.addEventListener('input', function (ev) {
    if (!cur || ev.target !== cur || silent) return;
    clearTimeout(timer);
    timer = setTimeout(function () { if (cur) fetchNow(cur); }, 160);
  });
  document.addEventListener('keydown', function (ev) {
    if (!cur || panel.hidden) return;
    if (ev.key === 'ArrowDown') { ev.preventDefault(); active = Math.min(items.length - 1, active + 1); mark(); }
    else if (ev.key === 'ArrowUp') { ev.preventDefault(); active = Math.max(0, active - 1); mark(); }
    else if (ev.key === 'Enter' && active >= 0) { ev.preventDefault(); choose(active); }
    else if (ev.key === 'Escape' || ev.key === 'Tab') { close(); }
  });
  panel.addEventListener('mousedown', function (ev) { ev.preventDefault(); });   // jangan kehilangan fokus input saat memilih
  document.addEventListener('submit', function () { close(); cur = null; }, true);
  window.addEventListener('resize', place);
  window.addEventListener('scroll', function (ev) { if (cur && !panel.contains(ev.target)) place(); }, true);
})();
