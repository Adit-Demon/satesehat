<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$user = admin_require(['admin', 'staff', 'kasir']);
admin_verify_csrf();

$id = (int)($_POST['order_id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
$allowed = ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'];

if ($id > 0 && in_array($status, $allowed, true)) {
    try {
        $stmt = db()->prepare('UPDATE orders SET status = ?, handled_by = ? WHERE id = ?');
        $stmt->execute([$status, (int)$user['id'], $id]);
        admin_log($user, 'update_order_status', 'orders', $id, $status);
    } catch (Throwable $e) {
        http_response_code(503);
        die('Gagal memperbarui status pesanan. Jalankan migration database.');
    }
}
header('Location: ' . app_url('/admin'));
exit;
