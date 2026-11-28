<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
$app = require __DIR__ . '/../config/app.php';

function normalize_phone(string $phone): string {
    $phone = preg_replace('/[^0-9]/', '', $phone) ?? '';
    if (str_starts_with($phone, '0')) return '62' . substr($phone, 1);
    if (str_starts_with($phone, '8')) return '62' . $phone;
    return $phone;
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') json_response(['success'=>false,'message'=>'Metode permintaan tidak valid.'],405);

    $name = trim((string)($_POST['customer_name'] ?? ''));
    $phone = normalize_phone((string)($_POST['phone'] ?? ''));
    $delivery = trim((string)($_POST['delivery_point'] ?? ''));
    $detail = trim((string)($_POST['delivery_detail'] ?? ''));
    $payment = trim((string)($_POST['payment_method'] ?? ''));
    $idempotencyKey = trim((string)($_POST['idempotency_key'] ?? ''));
    $items = json_decode((string)($_POST['items'] ?? '[]'), true);

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) throw new InvalidArgumentException('Nama pelanggan harus 3–100 karakter.');
    if (!preg_match('/^62[0-9]{8,13}$/', $phone)) throw new InvalidArgumentException('Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.');
    $allowedDelivery = ['UM (Universitas Negeri Malang)','UB (Universitas Brawijaya)','UIN Malang','UNISMA','UMM','Area Kampus Lainnya','Ambil Langsung'];
    if (!in_array($delivery, $allowedDelivery, true)) throw new InvalidArgumentException('Titik antar tidak valid.');
    $allowedPayment = ['QRIS','Transfer Bank','E-Wallet','COD'];
    if (!in_array($payment, $allowedPayment, true)) throw new InvalidArgumentException('Metode pembayaran tidak valid.');
    if (!is_array($items) || !$items) throw new InvalidArgumentException('Pilih minimal satu produk.');
    if ($idempotencyKey === '') $idempotencyKey = hash('sha256', $name.'|'.$phone.'|'.$_SERVER['REMOTE_ADDR'].'|'.microtime(true));
    if (mb_strlen($idempotencyKey) > 100) throw new InvalidArgumentException('Kunci pesanan tidak valid.');

    $pdo = db();

    try {
        $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='orders'")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('idempotency_key', $columns, true)) $pdo->exec('ALTER TABLE orders ADD COLUMN idempotency_key VARCHAR(100) NULL');
    } catch (Throwable) {}

    $pdo->beginTransaction();

    $existing = $pdo->prepare('SELECT * FROM orders WHERE idempotency_key = ? LIMIT 1');
    $existing->execute([$idempotencyKey]);
    $oldOrder = $existing->fetch();
    if ($oldOrder) {
        $oldItems = $pdo->prepare('SELECT oi.qty,p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
        $oldItems->execute([(int)$oldOrder['id']]);
        $summary = [];
        foreach ($oldItems->fetchAll() as $line) $summary[] = $line['qty'].'× '.$line['name'];
        $message = 'Pesanan lama ditemukan:\n'.implode('\n',$summary)."\n\nKode pesanan: {$oldOrder['order_code']}\nTotal: ".rupiah((int)$oldOrder['total_amount']);
        $pdo->commit();
        json_response(['success'=>true,'duplicate'=>true,'order_code'=>$oldOrder['order_code'],'total'=>(int)$oldOrder['total_amount'],'whatsapp_url'=>'https://wa.me/'.$app['whatsapp'].'?text='.urlencode($message)]);
    }

    $aggregated = [];
    foreach ($items as $item) {
        $productId = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        if ($productId <= 0 || $qty < 1 || $qty > 99) throw new InvalidArgumentException('Jumlah atau produk tidak valid.');
        $aggregated[$productId] = ($aggregated[$productId] ?? 0) + $qty;
        if ($aggregated[$productId] > 99) throw new InvalidArgumentException('Jumlah maksimum satu produk adalah 99.');
    }

    $total = 0;
    $orderLines = [];
    foreach ($aggregated as $productId => $qty) {
        $stmt = $pdo->prepare('SELECT id,name,price FROM products WHERE id=? AND is_active=1 FOR UPDATE');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        if (!$product) throw new InvalidArgumentException('Salah satu produk tidak tersedia.');
        $subtotal = (int)$product['price'] * $qty;
        $total += $subtotal;
        $orderLines[] = [$productId,$qty,(int)$product['price'],$subtotal,$product['name']];
    }

    $orderCode = '';
    for ($attempt=0;$attempt<5;$attempt++) {
        $orderCode = 'SSH-' . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)),0,8));
        try {
            $stmt = $pdo->prepare('INSERT INTO orders (order_code,customer_name,phone,delivery_point,delivery_detail,payment_method,total_amount,status,payment_status,idempotency_key) VALUES (?,?,?,?,?,?,?,\'Baru\',\'Belum Dibayar\',?)');
            $stmt->execute([$orderCode,$name,$phone,$delivery,$detail ?: null,$payment,$total,$idempotencyKey]);
            break;
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
            if ($attempt === 4) throw new RuntimeException('Kode pesanan gagal dibuat. Silakan coba lagi.');
        }
    }
    $orderId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id,product_id,qty,unit_price,subtotal) VALUES (?,?,?,?,?)');
    foreach ($orderLines as $line) $itemStmt->execute([$orderId,$line[0],$line[1],$line[2],$line[3]]);
    $pdo->commit();

    $summary = [];
    foreach ($orderLines as $line) $summary[] = $line[1].'× '.$line[4];
    $message = "Halo SATESEHAT, saya mau pesan:\n".implode("\n",array_map(fn($line)=>'- '.$line,$summary));
    $message .= "\n\nKode pesanan: {$orderCode}\nNama: {$name}\nNo. WA: {$phone}\nAntar ke: {$delivery}";
    if ($detail !== '') $message .= "\nLokasi: {$detail}";
    $message .= "\nPembayaran: {$payment}\nTotal: ".rupiah($total);

    json_response(['success'=>true,'duplicate'=>false,'order_code'=>$orderCode,'total'=>$total,'whatsapp_url'=>'https://wa.me/'.$app['whatsapp'].'?text='.urlencode($message)]);
} catch (InvalidArgumentException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>$e->getMessage()],422);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['success'=>false,'message'=>'Pesanan tidak dapat diproses. Silakan coba lagi.'],500);
}
