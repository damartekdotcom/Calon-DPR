// Skrip kecil: salin kode aspirasi dan konfirmasi sebelum menghapus.
(function () {
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-salin]');
    if (!b) return;
    var t = b.getAttribute('data-salin');
    if (navigator.clipboard) {
      navigator.clipboard.writeText(t).then(function () { b.textContent = 'Kode disalin'; }, function () {});
    }
  });
  document.addEventListener('submit', function (ev) {
    var f = ev.target.closest('form[data-yakin]');
    if (f && !window.confirm(f.getAttribute('data-yakin'))) ev.preventDefault();
  });
})();
