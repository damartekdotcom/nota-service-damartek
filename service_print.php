<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
need('service');
$s = q('SELECT * FROM service_orders WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$s || (!is_super() && (int)$s['branch_id'] !== bid())) { http_response_code(404); exit('Service tidak ditemukan.'); }
$nota = ($_GET['jenis'] ?? '') === 'nota';
$items = q('SELECT * FROM service_items WHERE service_id=? ORDER BY id', [$s['id']])->fetchAll();
$total = array_sum(array_map(fn($i) => $i['qty'] * $i['harga'], $items));

nota_head(($nota ? 'Nota Service ' : 'Tanda Terima ') . $s['no_nota']);
echo '<div class="c big">' . ($nota ? 'NOTA SERVICE' : 'TANDA TERIMA SERVICE') . '</div><br>';
echo '<table>'
    . '<tr><td>No</td><td class="r"><b>' . e($s['no_nota']) . '</b></td></tr>'
    . '<tr><td>Tanggal</td><td class="r">' . date('d/m/Y H:i', strtotime($s['created_at'])) . '</td></tr>'
    . '<tr><td>Customer</td><td class="r">' . e($s['customer']) . '</td></tr>'
    . '<tr><td>HP</td><td class="r">' . e($s['phone']) . '</td></tr>'
    . '<tr><td>Unit</td><td class="r">' . e(trim($s['merek'] . ' ' . $s['model'])) . '</td></tr>'
    . ($s['imei'] ? '<tr><td>IMEI/SN</td><td class="r">' . e($s['imei']) . '</td></tr>' : '')
    . '</table><hr>';
echo '<b>Keluhan:</b><br>' . nl2br(e($s['keluhan'])) . '<br>';
if ($s['kelengkapan']) echo '<b>Kelengkapan:</b> ' . e($s['kelengkapan']) . '<br>';
echo '<hr><table>';
if ($nota) {
    foreach ($items as $it) {
        echo '<tr><td colspan="2">' . e($it['nama']) . '</td></tr><tr><td>' . (int)$it['qty'] . ' x ' . rp($it['harga']) . '</td><td class="r">' . rp($it['qty'] * $it['harga']) . '</td></tr>';
    }
    echo '<tr><td><b>Total</b></td><td class="r"><b>' . rp($total) . '</b></td></tr>'
        . '<tr><td>DP</td><td class="r">' . rp($s['dp']) . '</td></tr>'
        . '<tr><td><b>Sisa</b></td><td class="r"><b>' . rp(max(0, $total - $s['dp'])) . '</b></td></tr>';
    if ($s['garansi_hari'] > 0 && $s['diambil_at']) {
        echo '<tr><td>Garansi</td><td class="r">s/d ' . date('d/m/Y', strtotime($s['diambil_at'] . ' +' . (int)$s['garansi_hari'] . ' days')) . '</td></tr>';
    }
} else {
    echo '<tr><td>Estimasi</td><td class="r">' . rp($s['estimasi']) . '</td></tr><tr><td>DP</td><td class="r">' . rp($s['dp']) . '</td></tr>';
}
echo '</table>';
nota_foot();
