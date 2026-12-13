<?php
require __DIR__ . '/inc/bootstrap.php';
if (user()) go('index.php');

$err = '';
if (post()) {
    $u = q('SELECT * FROM users WHERE username=? AND is_active=1', [trim($_POST['username'] ?? '')])->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        go($u['role'] === 'kasir' ? 'pos.php' : 'index.php');
    }
    $err = 'Username atau password salah.';
}
$cdn = 'https://cdnjs.cloudflare.com/ajax/libs/';
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk - <?= e(app_name()) ?></title>
<link rel="stylesheet" href="<?= $cdn ?>font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= $cdn ?>admin-lte/3.2.0/css/adminlte.min.css"></head>
<body class="hold-transition login-page"><div class="login-box">
<div class="login-logo"><i class="fas fa-file-invoice text-primary"></i> <b><?= e(app_name()) ?></b></div>
<div class="card"><div class="card-body login-card-body">
<p class="login-box-msg">Masuk untuk mulai bekerja</p>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf() ?>
<div class="input-group mb-3"><input name="username" class="form-control" placeholder="Username" required autofocus>
<div class="input-group-append"><div class="input-group-text"><span class="fas fa-user"></span></div></div></div>
<div class="input-group mb-3"><input type="password" name="password" class="form-control" placeholder="Password" required>
<div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div></div>
<button class="btn btn-primary btn-block">Masuk</button></form>
<p class="small text-muted mt-3 mb-0">Akun demo: superadmin, admin, kasir, teknisi, kasir2<br>Password semua: <b>demo123</b></p>
</div></div></div></body></html>
