<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('service');

function svc_load(int $id): ?array
{
    $s = q('SELECT * FROM service_orders WHERE id=?', [$id])->fetch();
    if (!$s) return null;
    if (!is_super() && (int)$s['branch_id'] !== bid()) return null;
    return $s;
}
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = svc_load($id);
if (!$s) { http_response_code(404); exit('Service tidak ditemukan.'); }
$locked = in_array($s['status'], ['diambil', 'batal'], true) && !is_super();

if (post()) {
    if ($locked) { flash('Service sudah ditutup, hanya superadmin yang bisa mengubah.', 'danger'); go('service_view.php?id=' . $id); }
    $act = $_POST['act'] ?? '';

    if ($act === 'status' && isset(SVC_STATUS[$_POST['status'] ?? ''])) {
        $st = $_POST['status'];
        $extra = '';
        if ($st === 'selesai') $extra = ', selesai_at=NOW()';
        if ($st === 'diambil') $extra = ', diambil_at=NOW(), garansi_hari=' . max(0, (int)($_POST['garansi_hari'] ?? 0));
        q("UPDATE service_orders SET status=? $extra WHERE id=?", [$st, $id]);
        q('INSERT INTO service_logs (service_id,status,catatan,user_id) VALUES (?,?,?,?)', [$id, $st, trim($_POST['catatan'] ?? ''), $u['id']]);
        flash('Status diubah menjadi ' . SVC_STATUS[$st][0] . '.');
    }

    if ($act === 'teknisi') {
        q('UPDATE service_orders SET teknisi_id=? WHERE id=?', [(int)$_POST['teknisi_id'] ?: null, $id]);
        flash('Teknisi disimpan.');
    }

    if ($act === 'item') {
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($pid) {
            // Sparepart dari stok cabang: stok berkurang.
            $p = q('SELECT * FROM products WHERE id=?', [$pid])->fetch();
            if (!$p || stock($pid, (int)$s['branch_id']) < $qty) { flash('Stok sparepart tidak cukup.', 'danger'); go('service_view.php?id=' . $id); }
            stock_add($pid, (int)$s['branch_id'], -$qty);
            q("INSERT INTO service_items (service_id,tipe,product_id,nama,qty,harga) VALUES (?,'part',?,?,?,?)", [$id, $pid, $p['nama'], $qty, $p['harga_jual']]);
        } else {
            $nama = trim($_POST['nama'] ?? '');
            if ($nama === '') { flash('Nama jasa wajib diisi.', 'danger'); go('service_view.php?id=' . $id); }
            q("INSERT INTO service_items (service_id,tipe,nama,qty,harga) VALUES (?,'jasa',?,?,?)", [$id, $nama, $qty, num($_POST['harga'] ?? 0)]);
        }
        flash('Rincian biaya ditambahkan.');
    }

    if ($act === 'hapus_item') {
        $it = q('SELECT * FROM service_items WHERE id=? AND service_id=?', [(int)$_POST['item_id'], $id])->fetch();
        if ($it) {
            if ($it['product_id']) stock_add((int)$it['product_id'], (int)$s['branch_id'], (int)$it['qty']); // kembalikan stok
            q('DELETE FROM service_items WHERE id=?', [$it['id']]);
            flash('Rincian dihapus.');
        }
    }
    go('service_view.php?id=' . $id);
}

$items = q('SELECT * FROM service_items WHERE service_id=? ORDER BY id', [$id])->fetchAll();
$logs = q('SELECT l.*, u.username FROM service_logs l LEFT JOIN users u ON u.id=l.user_id WHERE service_id=? ORDER BY l.id DESC', [$id])->fetchAll();
$teknisi = q("SELECT id,nama,username FROM users WHERE role='teknisi' AND is_active=1 AND branch_id=?", [$s['branch_id']])->fetchAll();
$parts = q('SELECT p.id,p.nama,p.harga_jual,st.qty FROM products p JOIN stocks st ON st.product_id=p.id AND st.branch_id=? WHERE st.qty>0 ORDER BY p.nama', [$s['branch_id']])->fetchAll();
$total = array_sum(array_map(fn($i) => $i['qty'] * $i['harga'], $items));
$sisa = $total - $s['dp'];

head('Service ' . $s['no_nota']);
if (!empty($_GET['cetak'])) echo '<script>window.open("service_print.php?id=' . $id . '","_blank")</script>';
?>
<div class="mb-3">
 <a href="service.php" class="btn btn-light"><i class="fas fa-arrow-left"></i> Daftar</a>
 <a href="service_print.php?id=<?= $id ?>" target="_blank" class="btn btn-outline-primary"><i class="fas fa-print"></i> Tanda Terima</a>
 <a href="service_print.php?id=<?= $id ?>&jenis=nota" target="_blank" class="btn btn-outline-success"><i class="fas fa-file-invoice"></i> Nota Pembayaran</a>
</div>
<div class="row">
<div class="col-lg-7">
 <div class="card"><div class="card-body">
  <h5 class="mb-1"><?= e($s['customer']) ?> <?= svc_badge($s['status']) ?></h5>
  <p class="text-muted mb-2"><?= e($s['phone']) ?> &middot; Masuk <?= date('d/m/Y H:i', strtotime($s['created_at'])) ?></p>
  <table class="table table-sm mb-0">
   <tr><th style="width:35%">Unit</th><td><?= e(trim($s['merek'] . ' ' . $s['model'])) ?></td></tr>
   <tr><th>IMEI / SN</th><td><?= e($s['imei'] ?: '-') ?></td></tr>
   <tr><th>Kelengkapan</th><td><?= e($s['kelengkapan'] ?: '-') ?></td></tr>
   <tr><th>Keluhan</th><td><?= nl2br(e($s['keluhan'])) ?></td></tr>
   <tr><th>Estimasi</th><td><?= rp($s['estimasi']) ?></td></tr>
   <tr><th>DP</th><td><?= rp($s['dp']) ?></td></tr>
   <?php if ($s['status'] === 'diambil' && $s['garansi_hari'] > 0): ?>
   <tr><th>Garansi</th><td><?= (int)$s['garansi_hari'] ?> hari, sampai <?= date('d/m/Y', strtotime($s['diambil_at'] . ' +' . (int)$s['garansi_hari'] . ' days')) ?></td></tr>
   <?php endif; ?>
  </table>
 </div></div>

 <div class="card"><div class="card-header"><b>Rincian Biaya</b></div><div class="card-body p-0">
  <table class="table table-sm mb-0"><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Harga</th><th class="text-right">Subtotal</th><th></th></tr>
  <?php foreach ($items as $it): ?>
   <tr><td><?= e($it['nama']) ?> <small class="text-muted">(<?= $it['tipe'] === 'part' ? 'sparepart' : 'jasa' ?>)</small></td>
   <td class="text-right"><?= (int)$it['qty'] ?></td><td class="text-right"><?= rp($it['harga']) ?></td><td class="text-right"><?= rp($it['qty'] * $it['harga']) ?></td>
   <td class="text-right"><?php if (!$locked): ?><form method="post" class="d-inline"><?= csrf() ?><input type="hidden" name="act" value="hapus_item"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="item_id" value="<?= $it['id'] ?>"><button class="btn btn-xs btn-link text-danger p-0" data-confirm="Hapus rincian ini?"><i class="fas fa-trash"></i></button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <tr><th colspan="3" class="text-right">Total</th><th class="text-right"><?= rp($total) ?></th><td></td></tr>
  <tr><td colspan="3" class="text-right">DP</td><td class="text-right">- <?= rp($s['dp']) ?></td><td></td></tr>
  <tr><th colspan="3" class="text-right">Sisa bayar</th><th class="text-right text-primary"><?= rp(max(0, $sisa)) ?></th><td></td></tr>
  </table>
 </div>
 <?php if (!$locked): ?>
 <div class="card-footer">
  <form method="post" class="form-row align-items-end"><?= csrf() ?><input type="hidden" name="act" value="item"><input type="hidden" name="id" value="<?= $id ?>">
   <div class="col-md-5 mb-2"><label class="small mb-0">Sparepart dari stok (opsional)</label><select name="product_id" class="form-control form-control-sm"><option value="">- jasa / item manual -</option>
   <?php foreach ($parts as $p) echo '<option value="' . $p['id'] . '">' . e($p['nama']) . ' (' . rp($p['harga_jual']) . ', stok ' . $p['qty'] . ')</option>'; ?></select></div>
   <div class="col-md-3 mb-2"><label class="small mb-0">Nama jasa</label><input name="nama" class="form-control form-control-sm" placeholder="Ganti LCD"></div>
   <div class="col-md-2 mb-2"><label class="small mb-0">Harga jasa</label><input name="harga" class="form-control form-control-sm rp"></div>
   <div class="col-md-1 mb-2"><label class="small mb-0">Qty</label><input name="qty" type="number" min="1" value="1" class="form-control form-control-sm"></div>
   <div class="col-md-1 mb-2"><button class="btn btn-sm btn-primary btn-block"><i class="fas fa-plus"></i></button></div>
  </form>
 </div>
 <?php endif; ?>
 </div>
</div>

<div class="col-lg-5">
 <?php if (!$locked): ?>
 <div class="card"><div class="card-header"><b>Ubah Status</b></div><div class="card-body">
  <form method="post"><?= csrf() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= $id ?>">
   <select name="status" class="form-control mb-2" onchange="document.getElementById('gar').style.display=this.value==='diambil'?'':'none'">
   <?php foreach (SVC_STATUS as $k => [$l]) echo '<option value="' . $k . '"' . ($k === $s['status'] ? ' selected' : '') . '>' . $l . '</option>'; ?></select>
   <div id="gar" style="display:none" class="mb-2"><label class="small mb-0">Garansi (hari)</label><input type="number" name="garansi_hari" min="0" value="7" class="form-control"></div>
   <input name="catatan" class="form-control mb-2" placeholder="Catatan (opsional)">
   <button class="btn btn-primary btn-block">Simpan Status</button>
  </form>
  <hr>
  <form method="post" class="form-inline"><?= csrf() ?><input type="hidden" name="act" value="teknisi"><input type="hidden" name="id" value="<?= $id ?>">
   <label class="mr-2">Teknisi</label><select name="teknisi_id" class="form-control form-control-sm mr-2"><option value="">-</option>
   <?php foreach ($teknisi as $t) echo '<option value="' . $t['id'] . '"' . ($t['id'] == $s['teknisi_id'] ? ' selected' : '') . '>' . e($t['nama'] ?: $t['username']) . '</option>'; ?></select>
   <button class="btn btn-sm btn-secondary">Simpan</button></form>
 </div></div>
 <?php else: ?>
 <div class="alert alert-secondary">Service ini sudah ditutup.</div>
 <?php endif; ?>

 <div class="card"><div class="card-header"><b>Riwayat</b></div><div class="card-body">
  <ul class="list-unstyled mb-0">
  <?php foreach ($logs as $l): ?>
   <li class="mb-2"><?= svc_badge($l['status']) ?> <small class="text-muted"><?= date('d/m/Y H:i', strtotime($l['created_at'])) ?> oleh <?= e($l['username']) ?></small>
   <?php if ($l['catatan']): ?><br><?= e($l['catatan']) ?><?php endif; ?></li>
  <?php endforeach; ?>
  </ul>
 </div></div>
</div>
</div>
<?php foot();
