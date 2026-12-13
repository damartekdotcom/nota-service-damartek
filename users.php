<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('users');

/* Admin cabang hanya mengelola pengguna di cabangnya dan tidak bisa membuat superadmin/admin. */
function role_allowed(string $role): bool
{
    return is_super() ? isset(ROLES[$role]) : in_array($role, ['kasir', 'teknisi'], true);
}
function user_editable(array $t): bool
{
    return is_super() || ((int)$t['branch_id'] === bid() && in_array($t['role'], ['kasir', 'teknisi'], true));
}

if (post()) {
    $act = $_POST['act'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $target = $id ? q('SELECT * FROM users WHERE id=?', [$id])->fetch() : null;
    if ($id && (!$target || !user_editable($target))) { http_response_code(403); exit('Tidak boleh mengubah pengguna ini.'); }

    if ($act === 'simpan') {
        $role = $_POST['role'] ?? 'kasir';
        $branch = is_super() ? (int)$_POST['branch_id'] : bid();
        $username = strtolower(trim($_POST['username'] ?? ''));
        $pass = $_POST['password'] ?? '';
        if (!role_allowed($role) || !preg_match('/^[a-z0-9_.]{3,40}$/', $username)) { flash('Username 3-40 huruf/angka dan peran harus valid.', 'danger'); go('users.php'); }
        if (!$id && strlen($pass) < 6) { flash('Password minimal 6 karakter.', 'danger'); go('users.php'); }
        try {
            if ($id) {
                if ($id === (int)$u['id']) $role = $u['role']; // tidak bisa menurunkan peran sendiri
                q('UPDATE users SET username=?,nama=?,phone=?,role=?,branch_id=? WHERE id=?', [$username, trim($_POST['nama'] ?? ''), trim($_POST['phone'] ?? ''), $role, $branch, $id]);
                if ($pass !== '') {
                    if (strlen($pass) < 6) { flash('Password minimal 6 karakter.', 'danger'); go('users.php'); }
                    q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                }
            } else {
                q('INSERT INTO users (username,nama,phone,password_hash,role,branch_id) VALUES (?,?,?,?,?,?)',
                    [$username, trim($_POST['nama'] ?? ''), trim($_POST['phone'] ?? ''), password_hash($pass, PASSWORD_DEFAULT), $role, $branch]);
            }
            flash('Pengguna disimpan.');
        } catch (PDOException $ex) { flash('Username sudah dipakai.', 'danger'); }
    }
    if ($act === 'aktif' && $target && $id !== (int)$u['id']) {
        q('UPDATE users SET is_active=1-is_active WHERE id=?', [$id]);
        flash($target['is_active'] ? 'Pengguna dinonaktifkan.' : 'Pengguna diaktifkan.');
    }
    go('users.php');
}

$rows = is_super()
    ? q('SELECT x.*, b.nama cabang FROM users x LEFT JOIN branches b ON b.id=x.branch_id ORDER BY b.is_pusat DESC, b.nama, x.username')->fetchAll()
    : q('SELECT x.*, b.nama cabang FROM users x LEFT JOIN branches b ON b.id=x.branch_id WHERE x.branch_id=? ORDER BY x.username', [bid()])->fetchAll();
$edit = !empty($_GET['edit']) ? q('SELECT * FROM users WHERE id=?', [(int)$_GET['edit']])->fetch() : null;
if ($edit && !user_editable($edit)) $edit = null;

head('Pengguna');
?>
<div class="row"><div class="col-lg-8">
<div class="card"><div class="card-body p-0 table-responsive"><table class="table table-sm table-hover mb-0">
<tr><th>Username</th><th>Nama</th><th>Peran</th><th>Cabang</th><th>Status</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr class="<?= $r['is_active'] ? '' : 'text-muted' ?>"><td><?= e($r['username']) ?></td><td><?= e($r['nama']) ?></td><td><?= e(ROLES[$r['role']] ?? $r['role']) ?></td>
<td><?= e($r['cabang']) ?></td><td><?= $r['is_active'] ? '<span class="badge badge-success">Aktif</span>' : '<span class="badge badge-secondary">Nonaktif</span>' ?></td>
<td class="text-right text-nowrap"><?php if (user_editable($r)): ?><a href="?edit=<?= $r['id'] ?>" class="btn btn-xs btn-outline-secondary"><i class="fas fa-pen"></i></a>
<?php if ($r['id'] != $u['id']): ?><form method="post" class="d-inline"><?= csrf() ?><input type="hidden" name="act" value="aktif"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-xs btn-outline-<?= $r['is_active'] ? 'danger' : 'success' ?>"><?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form><?php endif; endif; ?></td></tr>
<?php endforeach; ?>
</table></div></div>
</div><div class="col-lg-4">
<div class="card"><div class="card-header"><b><?= $edit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></b></div><div class="card-body">
<form method="post"><?= csrf() ?><input type="hidden" name="act" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
 <div class="form-group"><label>Username</label><input name="username" value="<?= e($edit['username'] ?? '') ?>" class="form-control" required></div>
 <div class="form-group"><label>Nama</label><input name="nama" value="<?= e($edit['nama'] ?? '') ?>" class="form-control"></div>
 <div class="form-group"><label>No. HP</label><input name="phone" value="<?= e($edit['phone'] ?? '') ?>" class="form-control"></div>
 <div class="form-group"><label>Peran</label><select name="role" class="form-control">
 <?php foreach (ROLES as $k => $l) if (role_allowed($k)) echo '<option value="' . $k . '"' . (($edit['role'] ?? 'kasir') === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select></div>
 <?php if (is_super()): ?><div class="form-group"><label>Cabang</label><select name="branch_id" class="form-control">
 <?php foreach (branches() as $br) echo '<option value="' . $br['id'] . '"' . (($edit['branch_id'] ?? 0) == $br['id'] ? ' selected' : '') . '>' . e($br['nama']) . '</option>'; ?></select></div><?php endif; ?>
 <div class="form-group"><label>Password <?= $edit ? '<small class="text-muted">(kosongkan jika tidak diganti)</small>' : '' ?></label><input type="password" name="password" class="form-control" <?= $edit ? '' : 'required' ?> minlength="6"></div>
 <button class="btn btn-primary btn-block">Simpan</button><?php if ($edit): ?><a href="users.php" class="btn btn-light btn-block">Batal</a><?php endif; ?>
</form>
<hr><small class="text-muted"><b>Hak akses:</b><br>Superadmin: semua menu, semua cabang.<br>Admin Cabang: semua menu di cabangnya, kelola kasir &amp; teknisi.<br>Kasir: Kasir, Service, Barang (lihat), Riwayat Penjualan miliknya.<br>Teknisi: Service saja.</small>
</div></div>
</div></div>
<?php foot();
