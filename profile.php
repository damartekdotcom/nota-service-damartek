<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need();

if (post()) {
    $nama = trim($_POST['nama'] ?? '');
    q('UPDATE users SET nama=?, phone=? WHERE id=?', [$nama, trim($_POST['phone'] ?? ''), $u['id']]);
    $new = $_POST['password_baru'] ?? '';
    if ($new !== '') {
        if (!password_verify($_POST['password_lama'] ?? '', $u['password_hash'])) { flash('Password lama salah.', 'danger'); go('profile.php'); }
        if (strlen($new) < 6) { flash('Password baru minimal 6 karakter.', 'danger'); go('profile.php'); }
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $u['id']]);
    }
    flash('Profil disimpan.');
    go('profile.php');
}
head('Profil Saya');
?>
<div class="card" style="max-width:520px"><div class="card-body"><form method="post"><?= csrf() ?>
<div class="form-group"><label>Username</label><input class="form-control" value="<?= e($u['username']) ?>" disabled></div>
<div class="form-group"><label>Nama</label><input name="nama" class="form-control" value="<?= e($u['nama']) ?>"></div>
<div class="form-group"><label>No. HP</label><input name="phone" class="form-control" value="<?= e($u['phone']) ?>"></div>
<hr><p class="text-muted small">Isi bagian ini hanya jika ingin mengganti password.</p>
<div class="form-group"><label>Password lama</label><input type="password" name="password_lama" class="form-control"></div>
<div class="form-group"><label>Password baru</label><input type="password" name="password_baru" class="form-control" minlength="6"></div>
<button class="btn btn-primary">Simpan</button></form></div></div>
<?php foot();
