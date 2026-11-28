<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        json_response(['success' => false, 'message' => 'Metode permintaan tidak valid.'], 405);
    }
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));
    if (mb_strlen($message) < 3) json_response(['message' => 'Tuliskan masukan minimal 3 karakter.'], 422);
    $stmt = db()->prepare('INSERT INTO feedbacks (customer_name, message) VALUES (?, ?)');
    $stmt->execute([$name ?: null, $message]);
    json_response(['success' => true, 'message' => 'Terima kasih, masukanmu berhasil dikirim.']);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => 'Database belum dapat dijangkau.'], 500);
}
