<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
$app = require __DIR__ . '/../config/app.php';

try {
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $delivery = trim((string)($_POST['delivery_point'] ?? ''));
    $detail = trim((string)($_POST['delivery_detail'] ?? ''));
    $payment = trim((string)($_POST['payment_method'] ?? ''));
    $items = json_decode((string)($_POST['items'] ?? '[]'), true);

    if ($name === '' || $phone === '' || $delivery === '' || $payment === '') {
        json_response(['success' => false, 'message' => 'Lengkapi seluruh data pesanan.'], 422);
    }
    if (!is_array($items) || count($items) === 0) {
        json_response(['success' => false, 'message' => 'Pilih minimal satu produk.'], 422);
    }

    $pdo = db();
    $pdo->beginTransaction();
    $total = 0;
    $orderLines = [];

    foreach ($items as $item) {
        $productId = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($productId <= 0 || $qty <= 0 || $qty > 99) {
            throw new InvalidArgumentException('Jumlah atau produk tidak valid.');
        }
        $stmt = $pdo->prepare('SELECT id, name, price FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) throw new InvalidArgumentException('Produk tidak tersedia.');
        $subtotal = (int)$product['price'] * $qty;
        $total += $subtotal;
        $orderLines[] = [$productId, $qty, (int)$product['price'], $subtotal, $product['name']];
    }

    $orderCode = 'SSH-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $stmt = $pdo->prepare('INSERT INTO orders (order_code, customer_name, phone, delivery_point, delivery_detail, payment_method, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$orderCode, $name, $phone, $delivery, $detail ?: null, $payment, $total]);
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, qty, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)');
    foreach ($orderLines as $line) {
        $itemStmt->execute([$orderId, $line[0], $line[1], $line[2], $line[3]]);
    }
    $pdo->commit();

    $summary = [];
    foreach ($orderLines as $line) $summary[] = $line[1] . '× ' . $line[4];
    $message = "Halo SATESEHAT, saya mau pesan:\n" . implode("\n", array_map(fn($v) => '- ' . $v, $summary));
    $message .= "\n\nNama: {$name}\nNo. WA: {$phone}\nAntar ke: {$delivery}";
    if ($detail !== '') $message .= "\nLokasi: {$detail}";
    $message .= "\nPembayaran: {$payment}\nTotal: " . rupiah($total) . "\nKode pesanan: {$orderCode}";

    json_response([
        'success' => true,
        'order_code' => $orderCode,
        'total' => $total,
        'whatsapp_url' => 'https://wa.me/' . $app['whatsapp'] . '?text=' . urlencode($message),
    ]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['success' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['success' => false, 'message' => 'Database belum dapat dijangkau.'], 500);
}
