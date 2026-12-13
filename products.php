<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('products');
$b = view_branch();
$boleh = in_array($u['role'], ['superadmin', 'admin'], true); // kasir hanya melihat

if (post()) {
    if (!$boleh) { http_response_code(403); exit('Hanya admin.'); }
    $act = $_POST['act'] ?? '';
    if ($act === 'simpan') {
        $id = (int)($_POST['id'] ?? 0);
        $data = [trim($_POST['barcode'] ?? '') ?: null, trim($_POST['nama'] ?? ''), num($_POST['harga_beli'] ?? 0), num($_POST['harga_jual'] ?? 0)];
        if ($data[1] === '') { flash('Nama barang wajib diisi.', 'danger'); go('products.php'); }
        try {
            if ($id) q('UPDATE products SET barcode=?,nama=?,harga_beli=?,harga_jual=? WHERE id=?', [...$data, $id]);
            else {
                q('INSERT INTO products (barcode,nama,harga_beli,harga_jual) VALUES (?,?,?,?)', $data);
                $id = (int)db()->lastInsertId();
            }
            $tambah = (int)($_POST['stok_tambah'] ?? 0);
            if ($tambah) stock_add($id, $b, $tambah);
            flash('Barang disimpan.');
        } catch (PDOException $ex) {
            flash('Barcode sudah dipakai barang lain.', 'danger');
        }
    }
    if ($act === 'hapus') {
        $id = (int)$_POST['id'];
        if (q('SELECT 1 FROM sale_items WHERE product_id=? LIMIT 1', [$id])->fetch()) flash('Barang sudah pernah terjual, tidak bisa dihapus.', 'danger');
        else { q('DELETE FROM stocks WHERE product_id=?', [$id]); q('DELETE FROM products WHERE id=?', [$id]); flash('Barang dihapus.'); }
    }
    go('products.php');
}

$cari = trim($_GET['q'] ?? '');
$rows = q('SELECT p.*, COALESCE(s.qty,0) stok FROM products p LEFT JOIN stocks s ON s.product_id=p.id AND s.branch_id=?
           WHERE p.nama LIKE ? OR p.barcode=? ORDER BY p.nama LIMIT 300', [$b, '%' . $cari . '%', $cari])->fetchAll();
$edit = $boleh && !empty($_GET['edit']) ? q('SELECT * FROM products WHERE id=?', [(int)$_GET['edit']])->fetch() : null;

head('Barang & Stok');
echo branch_picker($b);
if ($boleh): ?>
<div class="card"><div class="card-header"><b><?= $edit ? 'Edit Barang' : 'Tambah Barang' ?></b></div><div class="card-body">
<form method="post" class="form-row align-items-end"><?= csrf() ?><input type="hidden" name="act" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
 <div class="col-md-2 mb-2"><label class="small mb-0">Barcode</label><input name="barcode" value="<?= e($edit['barcode'] ?? '') ?>" class="form-control form-control-sm"></div>
 <div class="col-md-3 mb-2"><label class="small mb-0">Nama barang *</label><input name="nama" value="<?= e($edit['nama'] ?? '') ?>" class="form-control form-control-sm" required></div>
 <div class="col-md-2 mb-2"><label class="small mb-0">Harga beli</label><input name="harga_beli" value="<?= (int)($edit['harga_beli'] ?? 0) ?: '' ?>" class="form-control form-control-sm rp"></div>
 <div class="col-md-2 mb-2"><label class="small mb-0">Harga jual</label><input name="harga_jual" value="<?= (int)($edit['harga_jual'] ?? 0) ?: '' ?>" class="form-control form-control-sm rp"></div>
 <div class="col-md-1 mb-2"><label class="small mb-0">+ Stok</label><input name="stok_tambah" type="number" class="form-control form-control-sm" placeholder="0"></div>
 <div class="col-md-2 mb-2"><button class="btn btn-sm btn-primary btn-block">Simpan</button><?php if ($edit): ?><a href="products.php" class="btn btn-sm btn-light btn-block">Batal</a><?php endif; ?></div>
</form><small class="text-muted">"+ Stok" menambah stok di cabang <?= e(branch_name($b)) ?>. Isi angka minus untuk koreksi.</small>
</div></div>
<?php endif; ?>
<form class="form-inline mb-2"><input name="q" value="<?= e($cari) ?>" class="form-control form-control-sm mr-2" placeholder="Cari nama / barcode"><button class="btn btn-sm btn-secondary">Cari</button></form>
<div class="card"><div class="card-body p-0 table-responsive"><table class="table table-sm table-hover mb-0">
<tr><th>Barcode</th><th>Nama</th><?php if ($boleh): ?><th class="text-right">Harga beli</th><?php endif; ?><th class="text-right">Harga jual</th><th class="text-right">Stok</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['barcode']) ?></td><td><?= e($r['nama']) ?></td><?php if ($boleh): ?><td class="text-right"><?= rp($r['harga_beli']) ?></td><?php endif; ?>
<td class="text-right"><?= rp($r['harga_jual']) ?></td><td class="text-right <?= $r['stok'] <= 0 ? 'text-danger' : '' ?>"><?= (int)$r['stok'] ?></td>
<td class="text-right text-nowrap"><?php if ($boleh): ?><a href="?edit=<?= $r['id'] ?>" class="btn btn-xs btn-outline-secondary"><i class="fas fa-pen"></i></a>
<form method="post" class="d-inline"><?= csrf() ?><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-xs btn-outline-danger" data-confirm="Hapus barang ini?"><i class="fas fa-trash"></i></button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6" class="text-center text-muted p-3">Belum ada barang.</td></tr><?php endif; ?>
</table></div></div>
<?php foot();
