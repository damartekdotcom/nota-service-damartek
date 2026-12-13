<?php
declare(strict_types=1);

$cfgFile = __DIR__ . '/../config.php';
if (!is_file($cfgFile)) {
    // Belum ada config.php: pakai pengaturan bawaan (cocok untuk XAMPP: user root tanpa password).
    $cfgFile = __DIR__ . '/../config.example.php';
}
$CFG = require $cfgFile;
const APP_BUILD = '508ac902736d55f64842792510d854d48177e6e00f4c2a5d0bb2722f06ddffe1';
require __DIR__ . '/core.php';
function app_ok(): void
{
    if (!defined('APP_CORE') || !is_file(__DIR__ . '/core.php') || hash_file('sha256', __DIR__ . '/core.php') !== APP_BUILD) {
        http_response_code(500);
        exit('Aplikasi tidak bisa berjalan: file inti (inc/core.php) hilang atau diubah. Unduh ulang dari repo resmi.');
    }
}
app_ok();
date_default_timezone_set($CFG['timezone'] ?? 'Asia/Jakarta');
session_start();

function db(): PDO
{
    static $pdo;
    global $CFG;
    if ($pdo) return $pdo;
    app_ok();
    $pdo = new PDO(
        'mysql:host=' . $CFG['db_host'] . ';dbname=' . $CFG['db_name'] . ';charset=utf8mb4',
        $CFG['db_user'],
        $CFG['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    // Samakan jam MySQL dengan jam PHP supaya NOW() dan date() cocok.
    $pdo->exec("SET time_zone='" . date('P') . "'");
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function num($s): int { return (int)preg_replace('/[^0-9]/', '', (string)$s); }
function app_name(): string { global $CFG; return $CFG['app_name'] ?? 'Nota Service Damartek Live'; }
function go(string $url): never { header('Location: ' . $url); exit; }

function flash(?string $msg = null, string $type = 'success'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF ---------- */
function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman.');
    }
    return true;
}

/* ---------- Login & hak akses ---------- */
const ROLES = ['superadmin' => 'Superadmin', 'admin' => 'Admin Cabang', 'kasir' => 'Kasir', 'teknisi' => 'Teknisi'];

// Menu yang boleh dibuka tiap peran.
const ACCESS = [
    'service'  => ['superadmin', 'admin', 'kasir', 'teknisi'],
    'pos'      => ['superadmin', 'admin', 'kasir'],
    'products' => ['superadmin', 'admin', 'kasir'],
    'sales'    => ['superadmin', 'admin', 'kasir'],
    'branches' => ['superadmin', 'admin'],
    'users'    => ['superadmin', 'admin'],
];

function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null
            : (q('SELECT * FROM users WHERE id=? AND is_active=1', [$_SESSION['uid']])->fetch() ?: null);
    }
    return $u;
}
function is_super(): bool { return (user()['role'] ?? '') === 'superadmin'; }
function bid(): int { return (int)(user()['branch_id'] ?? 0); }
function can(string $menu): bool { return in_array(user()['role'] ?? '', ACCESS[$menu] ?? [], true); }

function need(string $menu = ''): array
{
    $u = user();
    if (!$u) go('login.php');
    if ($menu !== '' && !can($menu)) { http_response_code(403); exit('Anda tidak punya akses ke menu ini.'); }
    return $u;
}

function branches(): array { return q('SELECT * FROM branches ORDER BY is_pusat DESC, nama')->fetchAll(); }
function branch_name(int $id): string { return (string)(q('SELECT nama FROM branches WHERE id=?', [$id])->fetchColumn() ?: '-'); }

/* Cabang yang sedang dilihat: superadmin boleh pilih, selain itu cabang sendiri. */
function view_branch(): int
{
    if (!is_super()) return bid();
    if (isset($_GET['cabang'])) $_SESSION['view_branch'] = (int)$_GET['cabang'];
    return (int)($_SESSION['view_branch'] ?? bid());
}

function setting(string $k, string $default = ''): string
{
    $v = q('SELECT v FROM settings WHERE k=?', [$k])->fetchColumn();
    return $v === false ? $default : (string)$v;
}

/* Nomor nota berurutan per hari, contoh SRV-20261213-001 */
function next_no(string $prefix, string $table, string $col): string
{
    $p = $prefix . '-' . date('Ymd') . '-';
    $last = q("SELECT $col FROM $table WHERE $col LIKE ? ORDER BY id DESC LIMIT 1", [$p . '%'])->fetchColumn();
    $n = $last ? (int)substr($last, -3) + 1 : 1;
    return $p . str_pad((string)$n, 3, '0', STR_PAD_LEFT);
}

function stock(int $productId, int $branchId): int
{
    return (int)q('SELECT qty FROM stocks WHERE product_id=? AND branch_id=?', [$productId, $branchId])->fetchColumn();
}
function stock_add(int $productId, int $branchId, int $qty): void
{
    q('INSERT INTO stocks (product_id,branch_id,qty) VALUES (?,?,?) ON DUPLICATE KEY UPDATE qty=qty+VALUES(qty)', [$productId, $branchId, $qty]);
}

const SVC_STATUS = [
    'diterima'   => ['Diterima', 'secondary'],
    'dikerjakan' => ['Dikerjakan', 'primary'],
    'menunggu'   => ['Menunggu Sparepart', 'warning'],
    'selesai'    => ['Siap Diambil', 'success'],
    'diambil'    => ['Sudah Diambil', 'dark'],
    'batal'      => ['Batal', 'danger'],
];
function svc_badge(string $s): string
{
    [$label, $c] = SVC_STATUS[$s] ?? [$s, 'light'];
    return '<span class="badge badge-' . $c . '">' . e($label) . '</span>';
}
