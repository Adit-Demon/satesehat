<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
$app = require __DIR__ . '/../config/app.php';

function satesehat_admin_cookie(): string {
    return hash_hmac('sha256', 'satesehat-admin-authenticated', (string)(getenv('ADMIN_PASSWORD') ?: 'sate123'));
}

if (($_GET['logout'] ?? '') === '1') {
    setcookie('satesehat_admin', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => isset($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: ' . app_url('/admin'));
    exit;
}

if (($_POST['password'] ?? '') !== '') {
    if (hash_equals($app['admin_password'], (string)$_POST['password'])) {
        setcookie('satesehat_admin', satesehat_admin_cookie(), ['expires' => time() + 28800, 'path' => '/', 'secure' => isset($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
        header('Location: ' . app_url('/admin'));
        exit;
    }
    $loginError = 'Password salah.';
}

$adminAuthorized = isset($_COOKIE['satesehat_admin'])
    && hash_equals(satesehat_admin_cookie(), (string)$_COOKIE['satesehat_admin']);

if (!$adminAuthorized):
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Login Admin — SATESEHAT</title><link rel="stylesheet" href="<?= e(app_url('/assets/css/admin.css')) ?>"><link rel="stylesheet" href="<?= e(app_url('/assets/css/admin-redesign.css')) ?>"></head><body><form class="login" method="post"><h1>Admin SATESEHAT</h1><?php if (!empty($loginError)) echo '<p>'.e($loginError).'</p>'; ?><label>Password<input type="password" name="password" required></label><button>Masuk Dashboard</button></form></body></html><?php exit; endif;

try {
    $pdo = db();
    $orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();
    $feedbacks = $pdo->query("SELECT * FROM feedbacks ORDER BY created_at DESC")->fetchAll();
    $newCount = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='Baru'")->fetchColumn();
    $totalBox = (int)$pdo->query("SELECT COALESCE(SUM(qty),0) FROM order_items")->fetchColumn();
    $revenue = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'Dibatalkan'")->fetchColumn();
} catch (Throwable $e) { http_response_code(503); die('Database belum terhubung. Import database/satesehat-cloud.sql ke database online lalu atur environment variable DB_* di Vercel.'); }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Dashboard — SATESEHAT</title><link rel="stylesheet" href="<?= e(app_url('/assets/css/admin.css')) ?>"><link rel="stylesheet" href="<?= e(app_url('/assets/css/admin-redesign.css')) ?>"></head><body>
<nav class="admin-nav"><div class="container"><div class="brand">SATESEHAT • Admin</div><a href="<?= e(app_url('/admin?logout=1')) ?>">Keluar</a></div></nav>
<main class="container"><section class="stats"><div class="stat"><span>Pesanan Baru</span><strong><?= (int)$newCount ?></strong></div><div class="stat"><span>Total Box Terjual</span><strong><?= $totalBox ?></strong></div><div class="stat"><span>Nilai Pesanan</span><strong><?= rupiah($revenue) ?></strong></div></section>
<section class="panel"><h2>Daftar Pesanan</h2><div class="table-wrap"><table><thead><tr><th>Kode</th><th>Pelanggan</th><th>Antar</th><th>Pembayaran</th><th>Total</th><th>Status</th><th>Waktu</th></tr></thead><tbody><?php foreach($orders as $o): ?><tr><td><b><?=e($o['order_code'])?></b></td><td><?=e($o['customer_name'])?><br><small><?=e($o['phone'])?></small></td><td><?=e($o['delivery_point'])?></td><td><?=e($o['payment_method'])?></td><td><?=rupiah((int)$o['total_amount'])?></td><td><form method="post" action="<?= e(app_url('/admin/order-status')) ?>"><input type="hidden" name="order_id" value="<?=$o['id']?>"><select class="status" name="status" onchange="this.form.submit()"><option<?=$o['status']==='Baru'?' selected':''?>>Baru</option><option<?=$o['status']==='Diproses'?' selected':''?>>Diproses</option><option<?=$o['status']==='Selesai'?' selected':''?>>Selesai</option><option<?=$o['status']==='Dibatalkan'?' selected':''?>>Dibatalkan</option></select></form></td><td><?=e($o['created_at'])?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel"><h2>Masukan Pelanggan</h2><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Pesan</th><th>Waktu</th></tr></thead><tbody><?php foreach($feedbacks as $f): ?><tr><td><?=e($f['customer_name'] ?: 'Anonim')?></td><td><?=e($f['message'])?></td><td><?=e($f['created_at'])?></td></tr><?php endforeach; ?></tbody></table></div></section></main></body></html>
