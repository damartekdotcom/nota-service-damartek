<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = need('sales');
$b = view_branch();
$dari = $_GET['dari'] ?? date('Y-m-01');
$sampai = $_GET['sampai'] ?? date('Y-m-d');
$args = [$b, $dari, $sampai];
$own = '';
if ($u['role'] === 'kasir') { $own = ' AND s.user_id=?'; $args[] = $u['id']; }
$rows = q("SELECT s.*, u.username FROM sales s LEFT JOIN users u ON u.id=s.user_id
           WHERE s.branch_id=? AND DATE(s.created_at) BETWEEN ? AND ? $own ORDER BY s.id DESC LIMIT 500", $args)->fetchAll();
$sum = array_sum(array_map(fn($r) => $r['total'] - $r['diskon'], $rows));

head('Riwayat Penjualan');
echo branch_picker($b);
?>
<form class="form-inline mb-3"><input type="date" name="dari" value="<?= e($dari) ?>" class="form-control form-control-sm mr-2">
<input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control form-control-sm mr-2"><button class="btn btn-sm btn-secondary">Tampilkan</button></form>
<div class="card"><div class="card-header"><b><?= count($rows) ?> nota</b>, total <b><?= rp($sum) ?></b></div>
<div class="card-body p-0 table-responsive"><table class="table table-sm table-hover mb-0">
<tr><th>Nota</th><th>Waktu</th><th>Customer</th><th>Kasir</th><th>Metode</th><th class="text-right">Total</th><th></th></tr>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['no_nota']) ?></td><td><?= date('d/m/y H:i', strtotime($r['created_at'])) ?></td><td><?= e($r['customer']) ?></td>
<td><?= e($r['username']) ?></td><td><?= e($r['metode']) ?></td><td class="text-right"><?= rp($r['total'] - $r['diskon']) ?></td>
<td><a href="sale_print.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-xs btn-outline-primary"><i class="fas fa-print"></i></a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-center text-muted p-3">Belum ada penjualan.</td></tr><?php endif; ?>
</table></div></div>
<?php foot();
