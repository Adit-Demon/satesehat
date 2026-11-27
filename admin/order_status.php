<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
$app = require __DIR__ . '/../config/app.php';

$expectedCookie = hash_hmac('sha256', 'satesehat-admin-authenticated', (string)(getenv('ADMIN_PASSWORD') ?: 'sate123'));
if (!isset($_COOKIE['satesehat_admin']) || !hash_equals($expectedCookie, (string)$_COOKIE['satesehat_admin'])) {
    header('Location: ' . app_url('/admin'));
    exit;
}

$id = (int)($_POST['order_id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
$allowed = ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'];
if ($id > 0 && in_array($status, $allowed, true)) {
    $stmt = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
}
header('Location: ' . app_url('/admin'));
exit;
