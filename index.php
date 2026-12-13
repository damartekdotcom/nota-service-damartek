<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need();
$b = view_branch();
$today = date('Y-m-d');

$svcAktif = (int)q("SELECT COUNT(*) FROM service_orders WHERE branch_id=? AND status IN ('diterima','dikerjakan','menunggu')", [$b])->fetchColumn();
$svcSiap  = (int)q("SELECT COUNT(*) FROM service_orders WHERE branch_id=? AND status='selesai'", [$b])->fetchColumn();
$jual     = q('SELECT COUNT(*) n, COALESCE(SUM(total-diskon),0) t FROM sales WHERE branch_id=? AND DATE(created_at)=?', [$b, $today])->fetch();
$svcMasuk = (int)q('SELECT COUNT(*) FROM service_orders WHERE branch_id=? AND DATE(created_at)=?', [$b, $today])->fetchColumn();

head('Dashboard');
echo branch_picker($b);
$box = function ($val, $label, $color, $icon, $href) {
    echo '<div class="col-6 col-lg-3"><div class="small-box bg-' . $color . '"><div class="inner"><h3>' . $val . '</h3><p>' . $label . '</p></div>'
        . '<div class="icon"><i class="fas ' . $icon . '"></i></div><a href="' . $href . '" class="small-box-footer">Lihat <i class="fas fa-arrow-circle-right"></i></a></div></div>';
};
echo '<div class="row">';
$box($svcAktif, 'Service dalam proses', 'info', 'fa-tools', 'service.php');
$box($svcSiap, 'Siap diambil', 'success', 'fa-check', 'service.php?status=selesai');
$box($svcMasuk, 'Service masuk hari ini', 'secondary', 'fa-inbox', 'service.php');
$box($jual['n'] . '<sup style="font-size:14px"> nota</sup>', 'Penjualan hari ini: ' . rp($jual['t']), 'primary', 'fa-cash-register', can('sales') ? 'sales.php' : '#');
echo '</div>';

$rows = q('SELECT * FROM service_orders WHERE branch_id=? ORDER BY id DESC LIMIT 8', [$b])->fetchAll();
echo '<div class="card"><div class="card-header"><b>Service terbaru</b></div><div class="card-body p-0 table-responsive"><table class="table table-sm mb-0">'
    . '<tr><th>Nota</th><th>Customer</th><th>Unit</th><th>Status</th></tr>';
foreach ($rows as $r) {
    echo '<tr><td><a href="service_view.php?id=' . $r['id'] . '">' . e($r['no_nota']) . '</a></td><td>' . e($r['customer']) . '</td><td>'
        . e(trim($r['merek'] . ' ' . $r['model'])) . '</td><td>' . svc_badge($r['status']) . '</td></tr>';
}
if (!$rows) echo '<tr><td colspan="4" class="text-muted text-center p-3">Belum ada service.</td></tr>';
echo '</table></div></div>';
foot();
