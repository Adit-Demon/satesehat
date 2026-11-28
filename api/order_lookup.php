<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        json_response(['success' => false, 'message' => 'Metode permintaan tidak valid.'], 405);
    }

    $code = strtoupper(trim((string)($_GET['code'] ?? '')));
    $phone = preg_replace('/[^0-9]/', '', (string)($_GET['phone'] ?? '')) ?? '';

    if ($code === '' || !preg_match('/^SSH-[0-9]{6}-[A-Z0-9]{8}$/', $code)) {
        json_response(['success'=>false,'message'=>'Kode pesanan tidak valid.'],422);
    }
    if ($phone === '') {
        json_response(['success'=>false,'message'=>'Nomor WhatsApp diperlukan.'],422);
    }

    $pdo = db();
    $stmt = $pdo->prepare('SELECT id,order_code,customer_name,phone,delivery_point,payment_method,total_amount,status,payment_status,created_at FROM orders WHERE order_code=? LIMIT 1');
    $stmt->execute([$code]);
    $order = $stmt->fetch();

    if (!$order) json_response(['success'=>false,'message'=>'Pesanan tidak ditemukan.'],404);

    $normalizedStored = preg_replace('/[^0-9]/', '', (string)$order['phone']) ?? '';
    $normalizedInput = $phone;
    if (str_starts_with($normalizedStored, '62')) $normalizedInput = str_starts_with($normalizedInput,'62') ? $normalizedInput : '62'.ltrim($normalizedInput,'0');

    if ($normalizedStored !== $normalizedInput) json_response(['success'=>false,'message'=>'Kode pesanan atau nomor WhatsApp tidak cocok.'],404);

    $itemsStmt = $pdo->prepare('SELECT p.name,oi.qty,oi.unit_price,oi.subtotal FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
    $itemsStmt->execute([(int)$order['id']]);

    json_response([
        'success'=>true,
        'order'=>[
            'code'=>$order['order_code'],
            'status'=>$order['status'],
            'payment_status'=>$order['payment_status'],
            'payment_method'=>$order['payment_method'],
            'total'=>(int)$order['total_amount'],
            'delivery_point'=>$order['delivery_point'],
            'created_at'=>$order['created_at'],
            'items'=>$itemsStmt->fetchAll(),
        ],
    ]);
} catch (Throwable $e) {
    json_response(['success'=>false,'message'=>'Status pesanan tidak dapat dimuat.'],500);
}
