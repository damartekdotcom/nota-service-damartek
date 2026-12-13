<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('branches');
$b = view_branch();

if (post()) {
    $act = $_POST['act'] ?? '';
    if ($act === 'simpan' && is_super()) {
        $id = (int)($_POST['id'] ?? 0);
        $data = [strtoupper(trim($_POST['kode'] ?? '')), trim($_POST['nama'] ?? ''), trim($_POST['alamat'] ?? ''), trim($_POST['telp'] ?? '')];
        if ($data[0] === '' || $data[1] === '') { flash('Kode dan nama cabang wajib diisi.', 'danger'); go('branches.php'); }
        try {
            if ($id) q('UPDATE branches SET kode=?,nama=?,alamat=?,telp=? WHERE id=?', [...$data, $id]);
            else q('INSERT INTO branches (kode,nama,alamat,telp) VALUES (?,?,?,?)', $data);
            flash('Cabang disimpan.');
        } catch (PDOException $ex) { flash('Kode cabang sudah dipakai.', 'danger'); }
    }
    if ($act === 'hapus' && is_super()) {
        $id = (int)$_POST['id'];
        $dipakai = q('SELECT (SELECT COUNT(*) FROM users WHERE branch_id=?)+(SELECT COUNT(*) FROM sales WHERE branch_id=?)+(SELECT COUNT(*) FROM service_orders WHERE branch_id=?)', [$id, $id, $id])->fetchColumn();
        if ($dipakai || q('SELECT is_pusat FROM branches WHERE id=?', [$id])->fetchColumn()) flash('Cabang pusat atau cabang yang sudah punya data tidak bisa dihapus.', 'danger');
        else { q('DELETE FROM stocks WHERE branch_id=?', [$id]); q('DELETE FROM branches WHERE id=?', [$id]); flash('Cabang dihapus.'); }
    }
    if ($act === 'transfer') {
        $pid = (int)$_POST['product_id'];
        $to = (int)$_POST['to_branch'];
        $qty = (int)$_POST['qty'];
        if ($qty < 1 || $to === $b) flash('Isi jumlah dan pilih cabang tujuan yang berbeda.', 'danger');
        elseif (stock($pid, $b) < $qty) flash('Stok di cabang asal tidak cukup.', 'danger');
        else {
            db()->beginTransaction();
            stock_add($pid, $b, -$qty);
            stock_add($pid, $to, $qty);
            q('INSERT INTO stock_transfers (product_id,from_branch,to_branch,qty,catatan,user_id) VALUES (?,?,?,?,?,?)', [$pid, $b, $to, $qty, trim($_POST['catatan'] ?? ''), $u['id']]);
            db()->commit();
            flash('Transfer stok berhasil.');
        }
    }
    go('branches.php');
}

$list = q('SELECT br.*, (SELECT COUNT(*) FROM users WHERE branch_id=br.id) n_user,
           (SELECT COUNT(*) FROM service_orders WHERE branch_id=br.id AND status IN ("diterima","dikerjakan","menunggu")) n_svc
           FROM branches br ORDER BY is_pusat DESC, nama')->fetchAll();
$other = array_filter($list, fn($x) => (int)$x['id'] !== $b);
$P = q('SELECT p.id,p.nama,s.qty FROM products p JOIN stocks s ON s.product_id=p.id AND s.branch_id=? WHERE s.qty>0 ORDER BY p.nama', [$b])->fetchAll();
$log = q('SELECT t.*, p.nama barang, f.nama dari, k.nama ke, u.username FROM stock_transfers t JOIN products p ON p.id=t.product_id
          JOIN branches f ON f.id=t.from_branch JOIN branches k ON k.id=t.to_branch LEFT JOIN users u ON u.id=t.user_id
          WHERE t.from_branch=? OR t.to_branch=? ORDER BY t.id DESC LIMIT 30', [$b, $b])->fetchAll();
$edit = is_super() && !empty($_GET['edit']) ? q('SELECT * FROM branches WHERE id=?', [(int)$_GET['edit']])->fetch() : null;

head('Cabang & Transfer');
echo branch_picker($b);
?>
<div class="row"><div class="col-lg-7">
<div class="card"><div class="card-header"><b>Daftar Cabang</b></div><div class="card-body p-0 table-responsive"><table class="table table-sm mb-0">
<tr><th>Kode</th><th>Nama</th><th>Alamat</th><th class="text-right">Pengguna</th><th class="text-right">Service aktif</th><th></th></tr>
<?php foreach ($list as $r): ?>
<tr><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?> <?= $r['is_pusat'] ? '<span class="badge badge-info">Pusat</span>' : '' ?></td><td><?= e($r['alamat']) ?></td>
<td class="text-right"><?= (int)$r['n_user'] ?></td><td class="text-right"><?= (int)$r['n_svc'] ?></td>
<td class="text-right text-nowrap"><?php if (is_super()): ?><a href="?edit=<?= $r['id'] ?>" class="btn btn-xs btn-outline-secondary"><i class="fas fa-pen"></i></a>
<form method="post" class="d-inline"><?= csrf() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-xs btn-outline-danger" data-confirm="Hapus cabang ini?"><i class="fas fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
</table></div>
<?php if (is_super()): ?>
<div class="card-footer"><form method="post" class="form-row align-items-end"><?= csrf() ?><input type="hidden" name="act" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
 <div class="col-md-2 mb-2"><label class="small mb-0">Kode</label><input name="kode" value="<?= e($edit['kode'] ?? '') ?>" class="form-control form-control-sm" maxlength="10" required></div>
 <div class="col-md-3 mb-2"><label class="small mb-0">Nama</label><input name="nama" value="<?= e($edit['nama'] ?? '') ?>" class="form-control form-control-sm" required></div>
 <div class="col-md-3 mb-2"><label class="small mb-0">Alamat</label><input name="alamat" value="<?= e($edit['alamat'] ?? '') ?>" class="form-control form-control-sm"></div>
 <div class="col-md-2 mb-2"><label class="small mb-0">Telp</label><input name="telp" value="<?= e($edit['telp'] ?? '') ?>" class="form-control form-control-sm"></div>
 <div class="col-md-2 mb-2"><button class="btn btn-sm btn-primary btn-block"><?= $edit ? 'Simpan' : 'Tambah' ?></button></div>
</form></div>
<?php endif; ?>
</div>
</div>
<div class="col-lg-5">
<div class="card"><div class="card-header"><b>Transfer Stok</b> <small class="text-muted">dari <?= e(branch_name($b)) ?></small></div><div class="card-body">
<form method="post"><?= csrf() ?><input type="hidden" name="act" value="transfer">
 <select name="product_id" class="form-control mb-2" required><option value="">Pilih barang</option>
 <?php foreach ($P as $p) echo '<option value="' . $p['id'] . '">' . e($p['nama']) . ' (stok ' . $p['qty'] . ')</option>'; ?></select>
 <select name="to_branch" class="form-control mb-2" required><option value="">Cabang tujuan</option>
 <?php foreach ($other as $o) echo '<option value="' . $o['id'] . '">' . e($o['nama']) . '</option>'; ?></select>
 <input type="number" name="qty" min="1" class="form-control mb-2" placeholder="Jumlah" required>
 <input name="catatan" class="form-control mb-2" placeholder="Catatan (opsional)">
 <button class="btn btn-primary btn-block">Kirim</button>
</form></div></div>
<div class="card"><div class="card-header"><b>Riwayat Transfer</b></div><div class="card-body p-0"><table class="table table-sm mb-0">
<?php foreach ($log as $l): ?>
<tr><td><small><?= date('d/m H:i', strtotime($l['created_at'])) ?></small></td><td><?= e($l['barang']) ?> &times;<?= (int)$l['qty'] ?><br><small class="text-muted"><?= e($l['dari']) ?> &rarr; <?= e($l['ke']) ?> &middot; <?= e($l['username']) ?></small></td></tr>
<?php endforeach; if (!$log): ?><tr><td class="text-muted text-center p-3">Belum ada transfer.</td></tr><?php endif; ?>
</table></div></div>
</div></div>
<?php foot();
