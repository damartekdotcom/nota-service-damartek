<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('service');
$b = view_branch();

/* Simpan service baru */
if (post()) {
    $cust = trim($_POST['customer'] ?? '');
    if ($cust === '' || trim($_POST['keluhan'] ?? '') === '') { flash('Nama customer dan keluhan wajib diisi.', 'danger'); go('service.php'); }
    $no = next_no('SRV', 'service_orders', 'no_nota');
    $tek = (int)($_POST['teknisi_id'] ?? 0) ?: null;
    q('INSERT INTO service_orders (no_nota,branch_id,customer,phone,merek,model,imei,kelengkapan,keluhan,estimasi,dp,teknisi_id,user_id)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $no, $b, $cust, trim($_POST['phone'] ?? ''), trim($_POST['merek'] ?? ''), trim($_POST['model'] ?? ''),
        trim($_POST['imei'] ?? ''), trim($_POST['kelengkapan'] ?? ''), trim($_POST['keluhan']),
        num($_POST['estimasi'] ?? 0), num($_POST['dp'] ?? 0), $tek, $u['id'],
    ]);
    $id = (int)db()->lastInsertId();
    q('INSERT INTO service_logs (service_id,status,catatan,user_id) VALUES (?,?,?,?)', [$id, 'diterima', 'Unit diterima', $u['id']]);
    flash('Service ' . $no . ' tersimpan.');
    go('service_view.php?id=' . $id . (isset($_POST['cetak']) ? '&cetak=1' : ''));
}

/* Daftar service */
$status = $_GET['status'] ?? 'aktif';
$cari = trim($_GET['q'] ?? '');
$where = ['s.branch_id=?'];
$args = [$b];
if ($status === 'aktif') $where[] = "s.status IN ('diterima','dikerjakan','menunggu')";
elseif (isset(SVC_STATUS[$status])) { $where[] = 's.status=?'; $args[] = $status; }
if ($u['role'] === 'teknisi') { $where[] = '(s.teknisi_id=? OR s.teknisi_id IS NULL)'; $args[] = $u['id']; }
if ($cari !== '') {
    $where[] = '(s.no_nota LIKE ? OR s.customer LIKE ? OR s.phone LIKE ? OR s.merek LIKE ? OR s.model LIKE ?)';
    array_push($args, ...array_fill(0, 5, '%' . $cari . '%'));
}
$rows = q('SELECT s.*, t.nama teknisi FROM service_orders s LEFT JOIN users t ON t.id=s.teknisi_id
           WHERE ' . implode(' AND ', $where) . ' ORDER BY s.id DESC LIMIT 200', $args)->fetchAll();
$teknisi = q("SELECT id,nama,username FROM users WHERE role='teknisi' AND is_active=1 AND branch_id=?", [$b])->fetchAll();

head('Service');
echo branch_picker($b);
?>
<div class="mb-3"><button class="btn btn-primary" data-toggle="collapse" data-target="#baru"><i class="fas fa-plus"></i> Service Baru</button></div>

<div id="baru" class="collapse card"><div class="card-body"><form method="post"><?= csrf() ?>
<div class="form-row">
 <div class="form-group col-md-4"><label>Nama customer *</label><input name="customer" class="form-control" required></div>
 <div class="form-group col-md-4"><label>No. HP / WA</label><input name="phone" class="form-control" inputmode="tel"></div>
 <div class="form-group col-md-4"><label>Teknisi</label><select name="teknisi_id" class="form-control"><option value="">- belum ditentukan -</option>
 <?php foreach ($teknisi as $t) echo '<option value="' . $t['id'] . '">' . e($t['nama'] ?: $t['username']) . '</option>'; ?></select></div>
 <div class="form-group col-md-3"><label>Merek</label><input name="merek" class="form-control" placeholder="Samsung"></div>
 <div class="form-group col-md-3"><label>Model</label><input name="model" class="form-control" placeholder="A15"></div>
 <div class="form-group col-md-3"><label>IMEI / SN</label><input name="imei" class="form-control"></div>
 <div class="form-group col-md-3"><label>Kelengkapan</label><input name="kelengkapan" class="form-control" placeholder="Unit, charger"></div>
 <div class="form-group col-md-6"><label>Keluhan / kerusakan *</label><textarea name="keluhan" class="form-control" rows="2" required></textarea></div>
 <div class="form-group col-md-3"><label>Estimasi biaya</label><input name="estimasi" class="form-control rp" inputmode="numeric"></div>
 <div class="form-group col-md-3"><label>Uang muka (DP)</label><input name="dp" class="form-control rp" inputmode="numeric"></div>
</div>
<button class="btn btn-success">Simpan</button> <button name="cetak" value="1" class="btn btn-outline-success">Simpan &amp; Cetak Tanda Terima</button>
</form></div></div>

<form class="form-inline mb-2" method="get">
 <select name="status" class="form-control form-control-sm mr-2 mb-1">
  <option value="aktif">Dalam proses</option>
  <?php foreach (SVC_STATUS as $k => [$l]) echo '<option value="' . $k . '"' . ($status === $k ? ' selected' : '') . '>' . $l . '</option>'; ?>
  <option value="semua"<?= $status === 'semua' ? ' selected' : '' ?>>Semua</option>
 </select>
 <input name="q" value="<?= e($cari) ?>" class="form-control form-control-sm mr-2 mb-1" placeholder="Cari nota, nama, HP, unit">
 <button class="btn btn-sm btn-secondary mb-1">Cari</button>
</form>

<div class="card"><div class="card-body p-0 table-responsive"><table class="table table-hover table-sm mb-0">
<tr><th>Nota</th><th class="d-none d-md-table-cell">Tanggal</th><th>Customer</th><th>Unit</th><th class="d-none d-lg-table-cell">Keluhan</th><th class="d-none d-lg-table-cell">Teknisi</th><th>Status</th></tr>
<?php foreach ($rows as $r): ?>
<tr onclick="location='service_view.php?id=<?= $r['id'] ?>'" style="cursor:pointer">
 <td class="text-nowrap"><a href="service_view.php?id=<?= $r['id'] ?>"><?= e(substr($r['no_nota'], -3)) ?></a><span class="d-none d-md-inline small text-muted"> <?= e($r['no_nota']) ?></span><div class="d-md-none small text-muted"><?= date('d/m H:i', strtotime($r['created_at'])) ?></div></td>
 <td class="d-none d-md-table-cell"><?= date('d/m/y H:i', strtotime($r['created_at'])) ?></td>
 <td><?= e($r['customer']) ?><br><small class="text-muted"><?= e($r['phone']) ?></small></td>
 <td><?= e(trim($r['merek'] . ' ' . $r['model'])) ?></td>
 <td class="d-none d-lg-table-cell"><?= e(mb_strimwidth((string)$r['keluhan'], 0, 50, '...')) ?></td>
 <td class="d-none d-lg-table-cell"><?= e($r['teknisi'] ?? '-') ?></td>
 <td><?= svc_badge($r['status']) ?></td>
</tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted p-3">Tidak ada data.</td></tr><?php endif; ?>
</table></div></div>
<?php foot();
