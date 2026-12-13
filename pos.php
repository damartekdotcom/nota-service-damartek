<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('pos');
$b = bid(); // kasir selalu menjual dari stok cabangnya sendiri

if (post()) {
    $cart = json_decode($_POST['cart'] ?? '[]', true);
    if (!is_array($cart) || !$cart) { flash('Keranjang masih kosong.', 'danger'); go('pos.php'); }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $total = 0;
        $lines = [];
        foreach ($cart as $c) {
            $pid = (int)($c['id'] ?? 0);
            $qty = max(1, (int)($c['qty'] ?? 1));
            $p = q('SELECT p.*, COALESCE(s.qty,0) stok FROM products p LEFT JOIN stocks s ON s.product_id=p.id AND s.branch_id=? WHERE p.id=? FOR UPDATE', [$b, $pid])->fetch();
            if (!$p) throw new RuntimeException('Barang tidak ditemukan.');
            if ($p['stok'] < $qty) throw new RuntimeException('Stok ' . $p['nama'] . ' tinggal ' . $p['stok'] . '.');
            $lines[] = [$p, $qty];
            $total += $qty * $p['harga_jual'];
        }
        $diskon = min($total, num($_POST['diskon'] ?? 0));
        $bayar = num($_POST['bayar'] ?? 0);
        $metode = in_array($_POST['metode'] ?? '', ['tunai', 'transfer', 'qris'], true) ? $_POST['metode'] : 'tunai';
        if ($metode !== 'tunai') $bayar = $total - $diskon;
        if ($bayar < $total - $diskon) throw new RuntimeException('Uang bayar kurang.');

        $no = next_no('PJ', 'sales', 'no_nota');
        q('INSERT INTO sales (no_nota,branch_id,user_id,customer,total,diskon,bayar,kembali,metode) VALUES (?,?,?,?,?,?,?,?,?)',
            [$no, $b, $u['id'], trim($_POST['customer'] ?? '') ?: 'Umum', $total, $diskon, $bayar, $bayar - ($total - $diskon), $metode]);
        $sid = (int)$pdo->lastInsertId();
        foreach ($lines as [$p, $qty]) {
            q('INSERT INTO sale_items (sale_id,product_id,nama,qty,harga,modal) VALUES (?,?,?,?,?,?)', [$sid, $p['id'], $p['nama'], $qty, $p['harga_jual'], $p['harga_beli']]);
            stock_add((int)$p['id'], $b, -$qty);
        }
        $pdo->commit();
        flash('Transaksi ' . $no . ' tersimpan.');
        go('pos.php?cetak=' . $sid);
    } catch (RuntimeException $ex) {
        $pdo->rollBack();
        flash($ex->getMessage(), 'danger');
        go('pos.php');
    }
}

$products = q('SELECT p.id,p.barcode,p.nama,p.harga_jual harga,s.qty stok FROM products p JOIN stocks s ON s.product_id=p.id AND s.branch_id=? WHERE s.qty>0 ORDER BY p.nama', [$b])->fetchAll();
head('Kasir (POS)');
if (!empty($_GET['cetak'])) echo '<script>window.open("sale_print.php?id=' . (int)$_GET['cetak'] . '","_blank")</script>';
?>
<div class="row">
<div class="col-lg-7">
 <div class="card"><div class="card-body">
  <input id="cari" class="form-control form-control-lg" placeholder="Scan barcode atau ketik nama barang, tekan Enter" autofocus autocomplete="off">
  <div id="hasil" class="list-group mt-2" style="max-height:340px;overflow:auto"></div>
 </div></div>
</div>
<div class="col-lg-5">
 <div class="card"><div class="card-header"><b>Keranjang</b> <span class="small text-muted">Cabang <?= e(branch_name($b)) ?></span></div>
 <div class="card-body p-0"><table class="table table-sm mb-0" id="tcart"></table></div>
 <div class="card-footer">
  <form method="post" id="fbayar"><?= csrf() ?><input type="hidden" name="cart" id="cart">
   <div class="d-flex justify-content-between"><span>Total</span><span class="cart-total" id="ttotal">Rp 0</span></div>
   <div class="form-row">
    <div class="col-6 mb-2"><label class="small mb-0">Customer</label><input name="customer" class="form-control form-control-sm" placeholder="Umum"></div>
    <div class="col-6 mb-2"><label class="small mb-0">Diskon</label><input name="diskon" id="diskon" class="form-control form-control-sm rp"></div>
    <div class="col-6 mb-2"><label class="small mb-0">Metode</label><select name="metode" id="metode" class="form-control form-control-sm"><option value="tunai">Tunai</option><option value="transfer">Transfer</option><option value="qris">QRIS</option></select></div>
    <div class="col-6 mb-2"><label class="small mb-0">Bayar</label><input name="bayar" id="bayar" class="form-control form-control-sm rp"></div>
   </div>
   <div class="d-flex justify-content-between mb-2"><span>Kembalian</span><b id="kembali">Rp 0</b></div>
   <button class="btn btn-success btn-block btn-lg"><i class="fas fa-check"></i> Bayar &amp; Cetak</button>
  </form>
 </div></div>
</div>
</div>
<?php
$js = '<script>var PRODUK=' . json_encode($products, JSON_HEX_TAG | JSON_HEX_AMP) . ';</script><script src="assets/pos.js"></script>';
foot($js);
