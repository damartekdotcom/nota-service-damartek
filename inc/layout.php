<?php
const MENU = [
    ['index.php',    'Dashboard',          'fa-home',          ''],
    ['service.php',  'Service',            'fa-tools',         'service'],
    ['pos.php',      'Kasir (POS)',        'fa-cash-register', 'pos'],
    ['products.php', 'Barang & Stok',      'fa-box',           'products'],
    ['sales.php',    'Riwayat Penjualan',  'fa-receipt',       'sales'],
    ['branches.php', 'Cabang & Transfer',  'fa-code-branch',   'branches'],
    ['users.php',    'Pengguna',           'fa-users',         'users'],
];

function head(string $title): void
{
    app_ok();
    $u = user();
    $cdn = 'https://cdnjs.cloudflare.com/ajax/libs/';
    $self = basename($_SERVER['SCRIPT_NAME']);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($title) . ' - ' . e(app_name()) . '</title>'
        . '<link rel="stylesheet" href="' . $cdn . 'font-awesome/6.5.0/css/all.min.css">'
        . '<link rel="stylesheet" href="' . $cdn . 'admin-lte/3.2.0/css/adminlte.min.css">'
        . '<link rel="stylesheet" href="assets/app.css"></head>'
        . '<body class="hold-transition sidebar-mini"><div class="wrapper">'
        . '<nav class="main-header navbar navbar-expand navbar-white navbar-light"><ul class="navbar-nav">'
        . '<li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li>'
        . '<li class="nav-item d-none d-sm-block"><span class="nav-link font-weight-bold text-dark">' . e(app_name()) . '</span></li></ul>'
        . '<ul class="navbar-nav ml-auto"><li class="nav-item"><span class="nav-link"><i class="fas fa-store"></i> ' . e(branch_name((int)$u['branch_id'])) . '</span></li>'
        . '<li class="nav-item"><a class="nav-link" href="profile.php"><i class="fas fa-user-circle"></i> <span class="d-none d-md-inline">' . e($u['username']) . '</span></a></li>'
        . '<li class="nav-item"><a class="nav-link" href="logout.php" title="Keluar"><i class="fas fa-right-from-bracket"></i></a></li></ul></nav>'
        . '<aside class="main-sidebar sidebar-dark-primary elevation-4"><a href="index.php" class="brand-link"><i class="fas fa-file-invoice ml-3 mr-2"></i><span class="brand-text">Damartek Live</span></a>'
        . '<div class="sidebar"><div class="user-panel mt-3 pb-3 mb-3 d-flex"><div class="info"><a href="profile.php" class="d-block">' . e($u['nama'] ?: $u['username']) . '</a><small class="text-muted">' . e(ROLES[$u['role']] ?? $u['role']) . '</small></div></div>'
        . '<nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column">';
    foreach (MENU as [$href, $label, $icon, $key]) {
        if ($key !== '' && !can($key)) continue;
        $active = $self === $href ? ' active' : '';
        echo '<li class="nav-item"><a href="' . $href . '" class="nav-link' . $active . '"><i class="nav-icon fas ' . $icon . '"></i><p>' . $label . '</p></a></li>';
    }
    echo '</ul></nav></div></aside><div class="content-wrapper"><section class="content-header"><div class="container-fluid"><h1>' . e($title) . '</h1></div></section><section class="content"><div class="container-fluid">';
    if ($f = flash()) {
        echo '<div class="alert alert-' . e($f[0]) . '">' . e($f[1]) . '</div>';
    }
}

function foot(string $extra = ''): void
{
    $cdn = 'https://cdnjs.cloudflare.com/ajax/libs/';
    echo '</div></section></div><footer class="main-footer small text-muted">' . e(app_name()) . ' &middot; damartek.com</footer></div>'
        . '<script src="' . $cdn . 'jquery/3.6.0/jquery.min.js"></script>'
        . '<script src="' . $cdn . 'twitter-bootstrap/4.6.2/js/bootstrap.bundle.min.js"></script>'
        . '<script src="' . $cdn . 'admin-lte/3.2.0/js/adminlte.min.js"></script>'
        . '<script src="assets/app.js"></script>' . $extra . '</body></html>';
}

/* Pilihan cabang untuk superadmin (dropdown di atas tabel). */
function branch_picker(int $current): string
{
    if (!is_super()) return '';
    $h = '<form class="form-inline mb-3" method="get"><label class="mr-2">Cabang</label><select name="cabang" class="form-control form-control-sm" onchange="this.form.submit()">';
    foreach (branches() as $b) {
        $h .= '<option value="' . $b['id'] . '"' . ($b['id'] == $current ? ' selected' : '') . '>' . e($b['nama']) . '</option>';
    }
    return $h . '</select></form>';
}

/* Kop nota thermal 80 mm. */
function nota_head(string $title): void
{
    app_ok();
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>' . e($title) . '</title>'
        . '<link rel="stylesheet" href="assets/nota.css"></head><body>'
        . '<div class="bar"><button onclick="print()">Cetak</button> <button onclick="history.back()">Kembali</button></div>'
        . '<div class="c"><b class="toko">' . e(setting('nama_toko', app_name())) . '</b><br>'
        . e(setting('alamat_toko')) . '<br>' . e(setting('telp_toko')) . '</div><hr>';
}
function nota_foot(): void
{
    echo '<hr><div class="c small">' . nl2br(e(setting('catatan_nota', 'Terima kasih.'))) . '</div>'
        . '<script>setTimeout(function(){print()},400)</script></body></html>';
}
