<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
need('sales');
$s = q('SELECT s.*, u.username FROM sales s LEFT JOIN users u ON u.id=s.user_id WHERE s.id=?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$s || (!is_super() && (int)$s['branch_id'] !== bid())) { http_response_code(404); exit('Nota tidak ditemukan.'); }
$items = q('SELECT * FROM sale_items WHERE sale_id=? ORDER BY id', [$s['id']])->fetchAll();

nota_head('Nota ' . $s['no_nota']);
echo '<table><tr><td>' . e($s['no_nota']) . '</td><td class="r">' . date('d/m/Y H:i', strtotime($s['created_at'])) . '</td></tr>'
    . '<tr><td>Kasir: ' . e($s['username']) . '</td><td class="r">' . e($s['customer']) . '</td></tr></table><hr><table>';
foreach ($items as $it) {
    echo '<tr><td colspan="2">' . e($it['nama']) . '</td></tr><tr><td>' . (int)$it['qty'] . ' x ' . rp($it['harga']) . '</td><td class="r">' . rp($it['qty'] * $it['harga']) . '</td></tr>';
}
echo '</table><hr><table><tr><td>Total</td><td class="r">' . rp($s['total']) . '</td></tr>';
if ($s['diskon'] > 0) echo '<tr><td>Diskon</td><td class="r">- ' . rp($s['diskon']) . '</td></tr>';
echo '<tr><td><b>Grand total</b></td><td class="r"><b>' . rp($s['total'] - $s['diskon']) . '</b></td></tr>'
    . '<tr><td>Bayar (' . e($s['metode']) . ')</td><td class="r">' . rp($s['bayar']) . '</td></tr>'
    . '<tr><td>Kembali</td><td class="r">' . rp($s['kembali']) . '</td></tr></table>';
nota_foot();
