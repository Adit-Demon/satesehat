<?php
declare(strict_types=1);
session_start();
if (empty($_SESSION['admin'])) { header('Location: index.php'); exit; }
require_once __DIR__ . '/../includes/helpers.php';

$id = (int)($_POST['order_id'] ?? 0);
$status = (string)($_POST['status'] ?? '');
$allowed = ['Baru', 'Diproses', 'Selesai', 'Dibatalkan'];
if ($id > 0 && in_array($status, $allowed, true)) {
    $stmt = db()->prepare('UPDATE orders SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
}
header('Location: index.php');
exit;
