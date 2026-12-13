// Keranjang kasir: cari barang, tambah, ubah qty, hitung total & kembalian.
(function () {
  var cart = [];
  var cari = document.getElementById('cari'), hasil = document.getElementById('hasil');
  var rp = function (n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); };
  var angka = function (id) { return Number(String(document.getElementById(id).value).replace(/[^0-9]/g, '')) || 0; };

  function total() { return cart.reduce(function (t, c) { return t + c.qty * c.harga; }, 0); }

  function render() {
    var t = document.getElementById('tcart');
    t.innerHTML = '';
    if (!cart.length) t.innerHTML = '<tr><td class="text-muted text-center p-3">Belum ada barang.</td></tr>';
    cart.forEach(function (c, i) {
      var tr = document.createElement('tr');
      tr.innerHTML = '<td></td><td style="width:90px"><input type="number" min="1" class="form-control form-control-sm"></td>' +
        '<td class="text-right"></td><td><button type="button" class="btn btn-xs btn-link text-danger"><i class="fas fa-times"></i></button></td>';
      tr.cells[0].textContent = c.nama;
      var q = tr.querySelector('input');
      q.value = c.qty; q.max = c.stok;
      q.addEventListener('change', function () { c.qty = Math.max(1, Math.min(c.stok, parseInt(q.value, 10) || 1)); render(); });
      tr.cells[2].textContent = rp(c.qty * c.harga);
      tr.querySelector('button').addEventListener('click', function () { cart.splice(i, 1); render(); });
      t.appendChild(tr);
    });
    var bayarNet = total() - angka('diskon');
    document.getElementById('ttotal').textContent = rp(bayarNet);
    var k = angka('bayar') - bayarNet;
    document.getElementById('kembali').textContent = document.getElementById('metode').value === 'tunai' ? rp(Math.max(0, k)) : '-';
    document.getElementById('cart').value = JSON.stringify(cart.map(function (c) { return { id: c.id, qty: c.qty }; }));
  }

  function tambah(p) {
    var c = cart.find(function (x) { return x.id == p.id; });
    if (c) { if (c.qty < c.stok) c.qty++; } else cart.push({ id: p.id, nama: p.nama, harga: Number(p.harga), stok: Number(p.stok), qty: 1 });
    cari.value = ''; hasil.innerHTML = ''; cari.focus(); render();
  }

  function tampil() {
    var k = cari.value.trim().toLowerCase();
    hasil.innerHTML = '';
    if (!k) return [];
    var list = PRODUK.filter(function (p) { return p.nama.toLowerCase().indexOf(k) > -1 || (p.barcode || '') === k; }).slice(0, 30);
    list.forEach(function (p) {
      var a = document.createElement('a');
      a.href = '#'; a.className = 'list-group-item list-group-item-action d-flex justify-content-between';
      a.innerHTML = '<span></span><span class="text-nowrap"></span>';
      a.firstChild.textContent = p.nama + ' (stok ' + p.stok + ')';
      a.lastChild.textContent = rp(p.harga);
      a.addEventListener('click', function (ev) { ev.preventDefault(); tambah(p); });
      hasil.appendChild(a);
    });
    if (!list.length) hasil.innerHTML = '<div class="list-group-item text-muted">Tidak ditemukan.</div>';
    return list;
  }

  cari.addEventListener('input', tampil);
  cari.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Enter') return;
    ev.preventDefault();
    var list = tampil();
    if (list.length === 1 || (list[0] && list[0].barcode === cari.value.trim())) tambah(list[0]);
  });
  ['diskon', 'bayar', 'metode'].forEach(function (id) { document.getElementById(id).addEventListener('input', render); });
  document.getElementById('metode').addEventListener('change', render);
  document.getElementById('fbayar').addEventListener('submit', function (ev) {
    if (!cart.length) { ev.preventDefault(); alert('Keranjang masih kosong.'); }
  });
  render();
})();
