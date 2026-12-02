/* Presensi & Izin Siswa - JavaScript Native (tanpa library) */
(function () {
  'use strict';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Modal ---------- */
  function openModal(id, data, title) {
    var m = document.getElementById(id);
    if (!m) return;
    var form = $('form', m);
    if (form) { form.reset(); clearErrors(form); }
    if (title) { var t = $('[data-modal-title]', m); if (t) t.textContent = title; }
    $$('img.preview', m).forEach(function (i) { i.style.display = 'none'; });
    if (data) fill(m, data);
    m.classList.add('show');
    var first = $('input:not([type=hidden]):not([type=radio]),select,textarea', m);
    if (first) setTimeout(function () { first.focus(); }, 50);
  }
  function closeModal(m) { if (m) m.classList.remove('show'); }

  /** Isi field form (by name), teks ([data-bind]) dan gambar/link ([data-bind-src]) dari objek data. */
  function fill(m, data) {
    Object.keys(data).forEach(function (k) {
      var v = data[k] === null ? '' : data[k];
      $$('[name="' + k + '"]', m).forEach(function (el) { el.value = v; });
      $$('[data-bind="' + k + '"]', m).forEach(function (el) { el.textContent = v === '' ? '-' : v; });
      $$('[data-bind-src="' + k + '"]', m).forEach(function (el) {
        var attr = el.tagName === 'A' ? 'href' : 'src';
        if (v) { el.setAttribute(attr, v); el.style.display = ''; } else { el.removeAttribute(attr); el.style.display = 'none'; }
      });
      $$('[data-bind-show="' + k + '"]', m).forEach(function (el) { el.style.display = v ? '' : 'none'; });
    });
  }

  /* ---------- Validasi form client-side ---------- */
  function clearErrors(form) {
    $$('.field-error', form).forEach(function (n) { n.remove(); });
    $$('.invalid', form).forEach(function (n) { n.classList.remove('invalid'); });
  }
  function setError(el, msg) {
    el.classList.add('invalid');
    var s = document.createElement('small');
    s.className = 'field-error';
    s.textContent = msg;
    el.insertAdjacentElement('afterend', s);
  }
  function validateForm(form) {
    clearErrors(form);
    var idEl = form.elements.namedItem('id');
    var isNew = idEl ? idEl.value === '' : false;
    var first = null;
    function fail(el, msg) { setError(el, msg); if (!first) first = el; }

    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.disabled || ['hidden', 'radio', 'checkbox', 'submit', 'button'].indexOf(el.type) > -1) return;
      var val = (el.type === 'file') ? el.value : el.value.trim();
      var need = el.required || (el.hasAttribute('data-required-new') && isNew);
      if (need && val === '') { fail(el, 'Kolom ini wajib diisi.'); return; }
      if (val === '') return;
      var min = parseInt(el.getAttribute('minlength') || '0', 10);
      if (min && val.length < min) { fail(el, 'Minimal ' + min + ' karakter.'); return; }
      var pat = el.getAttribute('pattern');
      if (pat && !new RegExp('^(?:' + pat + ')$').test(val)) { fail(el, el.getAttribute('data-pattern-msg') || 'Format tidak valid.'); return; }
      var after = el.getAttribute('data-after');
      if (after) {
        var other = form.elements.namedItem(after);
        if (other && other.value && val < other.value) { fail(el, 'Tanggal tidak boleh sebelum tanggal mulai.'); return; }
      }
      if (el.type === 'file' && el.files && el.files[0]) {
        var f = el.files[0];
        if (f.size > 2 * 1024 * 1024) { fail(el, 'Ukuran file maksimal 2 MB.'); return; }
        if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { fail(el, 'Format harus JPG, PNG, atau WEBP.'); return; }
      }
    });
    if (first) first.focus();
    return !first;
  }
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!(f.matches && f.matches('form[data-validate]'))) return;
    var ok = validateForm(f);
    // Penolakan izin wajib disertai catatan
    var c = f.elements.namedItem('catatan');
    if (ok && c && e.submitter && e.submitter.value === 'tolak' && c.value.trim() === '') {
      setError(c, 'Catatan wajib diisi saat menolak.'); c.focus(); ok = false;
    }
    if (!ok) e.preventDefault();
  });

  /* ---------- Klik (delegasi event) ---------- */
  document.addEventListener('click', function (e) {
    var t = e.target;
    var op = t.closest('[data-modal-open]');
    if (op) {
      openModal(op.getAttribute('data-modal-open'), op.dataset.fill ? JSON.parse(op.dataset.fill) : null, op.dataset.title);
      return;
    }
    if (t.closest('[data-modal-close]') || (t.classList && t.classList.contains('modal'))) {
      closeModal(t.closest('.modal')); return;
    }
    var cf = t.closest('[data-confirm]');
    if (cf && !window.confirm(cf.getAttribute('data-confirm'))) { e.preventDefault(); return; }
    if (t.closest('#menu-toggle')) { document.body.classList.toggle('menu-open'); return; }
    var all = t.closest('[data-set-all]');
    if (all) {
      var val = all.getAttribute('data-set-all');
      $$('select.status-select', all.closest('form')).forEach(function (sel) { sel.value = val; colorSelect(sel); });
      return;
    }
    if (t.closest('[data-print]')) window.print();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') $$('.modal.show').forEach(closeModal);
  });

  /* ---------- Live search / filter (AJAX fetch) ---------- */
  var timer;
  function liveSearch(inp) {
    var form = inp.closest('form');
    var params = new URLSearchParams(new FormData(form));
    params.delete('page');
    var url = (form.getAttribute('action') || window.location.pathname) + '?' + params.toString();
    fetch(url, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (html) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var nw = doc.getElementById('table-container'), old = document.getElementById('table-container');
        if (nw && old) { old.replaceWith(nw); history.replaceState(null, '', url); }
      })
      .catch(function () { form.submit(); });
  }
  document.addEventListener('input', function (e) {
    var inp = e.target.closest('input[data-live-search]');
    if (!inp) return;
    clearTimeout(timer);
    timer = setTimeout(function () { liveSearch(inp); }, 300);
  });
  document.addEventListener('change', function (e) {
    var sel = e.target.closest('select[data-live-search]');
    if (sel) liveSearch(sel);
    var sub = e.target.closest('[data-autosubmit]');
    if (sub) sub.closest('form').submit();
  });

  /* ---------- Preview foto bukti ---------- */
  document.addEventListener('change', function (e) {
    var inp = e.target;
    if (!inp.matches || !inp.matches('input[type=file][data-preview]')) return;
    var img = document.getElementById(inp.getAttribute('data-preview'));
    if (!img) return;
    var f = inp.files && inp.files[0];
    if (f && f.type.indexOf('image/') === 0) { img.src = URL.createObjectURL(f); img.style.display = 'block'; }
    else { img.style.display = 'none'; }
  });

  /* ---------- Kalkulasi otomatis lama izin (hari kerja Senin-Jumat) ---------- */
  function hitungDurasi(form) {
    var out = $('[data-duration]', form);
    var a = form.elements.namedItem('tanggal_mulai'), b = form.elements.namedItem('tanggal_selesai');
    if (!out || !a || !b || !a.value || !b.value) { if (out) out.textContent = '-'; return; }
    var d = new Date(a.value + 'T00:00:00'), end = new Date(b.value + 'T00:00:00'), n = 0;
    if (end < d) { out.textContent = 'Tanggal selesai tidak valid'; return; }
    for (; d <= end; d.setDate(d.getDate() + 1)) { var w = d.getDay(); if (w !== 0 && w !== 6) n++; }
    out.textContent = n + ' hari kerja';
  }
  document.addEventListener('change', function (e) {
    var f = e.target.form;
    if (f && f.hasAttribute('data-calc-duration') && /^tanggal_(mulai|selesai)$/.test(e.target.name)) hitungDurasi(f);
  });

  /* ---------- Warna dropdown status presensi ---------- */
  function colorSelect(sel) { sel.className = sel.className.replace(/\bst-\w\b/g, "").trim() + " st-" + sel.value; }
  $$('select.status-select').forEach(colorSelect);
  document.addEventListener('change', function (e) { if (e.target.matches && e.target.matches('select.status-select')) colorSelect(e.target); });
  document.addEventListener('click', function (e) {   // tutup dropdown user saat klik di luar
    var d = document.querySelector('details.user-menu[open]');
    if (d && !d.contains(e.target)) d.removeAttribute('open');
  });

  /* ---------- Auto-hide notifikasi ---------- */
  setTimeout(function () { $$('.alert[data-autohide]').forEach(function (a) { a.style.display = 'none'; }); }, 6000);
})();
