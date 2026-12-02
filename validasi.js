// Validasi form sisi client (JavaScript native)
document.querySelectorAll('form[data-validate]').forEach(function (form) {
  var box = form.querySelector('#js-error');
  function tampil(msg, el) { box.textContent = msg; box.hidden = false; if (el) el.focus(); }
  form.addEventListener('submit', function (ev) {
    box.hidden = true;
    var fields = form.querySelectorAll('[required]');
    for (var i = 0; i < fields.length; i++) {
      if (fields[i].value.trim() === '') {
        ev.preventDefault();
        return tampil('Kolom "' + (fields[i].closest('label') ? fields[i].closest('label').firstChild.textContent.trim() : fields[i].name) + '" wajib diisi.', fields[i]);
      }
    }
    var pw = form.querySelector('[name=password]'), kf = form.querySelector('[name=konfirmasi]');
    if (kf) {
      if (pw.value.length < 6) { ev.preventDefault(); return tampil('Password minimal 6 karakter.', pw); }
      if (pw.value !== kf.value) { ev.preventDefault(); return tampil('Konfirmasi password tidak sama.', kf); }
    }
  });
});
