// Format input uang (class "rp") menjadi "Rp 10.000" saat diketik, kirim angka polos saat submit.
(function () {
  function digits(v) { return String(v || '').replace(/[^0-9]/g, ''); }
  function fmt(el) { var d = digits(el.value); el.value = d ? 'Rp ' + Number(d).toLocaleString('id-ID') : ''; }
  document.querySelectorAll('input.rp').forEach(function (el) {
    fmt(el);
    el.addEventListener('input', function () { fmt(el); });
  });
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function () {
      f.querySelectorAll('input.rp').forEach(function (el) { el.value = digits(el.value); });
    });
  });
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) { if (!confirm(el.dataset.confirm)) ev.preventDefault(); });
  });
})();
