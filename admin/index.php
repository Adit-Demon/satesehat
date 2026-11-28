<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$app = require __DIR__ . '/../config/app.php';

if (($_GET['logout'] ?? '') === '1') {
    setcookie('satesehat_session', '', ['expires' => time() - 3600, 'path' => '/', 'secure' => isset($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    header('Location: ' . app_url('/admin'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = strtolower(trim((string)($_POST['username'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    try {
        ensure_role_schema();
        $pdo = db();

        if ($username === 'admin') {
            $adminStmt = $pdo->prepare('SELECT id, password_hash FROM app_users WHERE username = ? LIMIT 1');
            $adminStmt->execute(['admin']);
            $adminRow = $adminStmt->fetch();

            if (!$adminRow) {
                $stmt = $pdo->prepare("INSERT INTO app_users (username, password_hash, full_name, role, is_active) VALUES ('admin', ?, 'Administrator', 'admin', 1)");
                $stmt->execute([password_hash(admin_secret(), PASSWORD_DEFAULT)]);
            } elseif (!password_verify(admin_secret(), (string)$adminRow['password_hash'])) {
                $stmt = $pdo->prepare('UPDATE app_users SET password_hash = ?, full_name = ?, role = ?, is_active = 1 WHERE id = ?');
                $stmt->execute([password_hash(admin_secret(), PASSWORD_DEFAULT), 'Administrator', 'admin', (int)$adminRow['id']]);
            }
        }

        $count = (int)$pdo->query('SELECT COUNT(*) FROM app_users')->fetchColumn();
        if ($count === 0) {
            $bootstrapPassword = admin_secret();
            $stmt = $pdo->prepare("INSERT INTO app_users (username, password_hash, full_name, role) VALUES ('admin', ?, 'Administrator', 'admin')");
            $stmt->execute([password_hash($bootstrapPassword, PASSWORD_DEFAULT)]);
        }
        $stmt = $pdo->prepare('SELECT * FROM app_users WHERE username = ? AND is_active = 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, (string)$user['password_hash'])) {
            $pdo->prepare('UPDATE app_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?')->execute([(int)$user['id']]);
            setcookie('satesehat_session', admin_token($user), ['expires' => time() + 28800, 'path' => '/', 'secure' => isset($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
            admin_log($user, 'login');
            header('Location: ' . app_url('/admin'));
            exit;
        }
        $loginError = 'Username atau password salah.';
    } catch (Throwable $e) {
        $loginError = 'Gagal masuk: ' . $e->getMessage();
    }
}

$currentUser = admin_user();
if (!$currentUser):
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk — SATESEHAT Admin</title><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin.css')) ?>"><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin-role.css')) ?>"><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin-polish.css')) ?>"></head><body class="login-page"><form class="login" method="post"><div class="login-logo">S</div><h1>Masuk Dashboard</h1><p>Gunakan akun Admin, Staff, atau Kasir.</p><?php if (!empty($loginError)) echo '<p class="login-error">'.e($loginError).'</p>'; ?><input type="hidden" name="login" value="1"><label>Username<input name="username" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button type="submit">Masuk</button></form></body></html><?php exit; endif;

$csrf = admin_csrf_token();
$role = (string)$currentUser['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    admin_verify_csrf();
    $action = (string)$_POST['action'];
    try {
        $pdo = db();
        if ($action === 'order_status' && in_array($role, ['admin','staff','kasir'], true)) {
            $id = (int)$_POST['order_id']; $status = (string)$_POST['status'];
            $allowed = ['Baru','Diproses','Selesai','Dibatalkan'];
            if ($id > 0 && in_array($status, $allowed, true)) {
                $row = $pdo->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE');
                $row->execute([$id]);
                $current = (string)($row->fetchColumn() ?: '');
                $transitions = [
                    'Baru' => ['Diproses','Dibatalkan'],
                    'Diproses' => ['Selesai','Dibatalkan'],
                    'Selesai' => [],
                    'Dibatalkan' => [],
                ];
                if ($current === '' || $status === $current || in_array($status, $transitions[$current] ?? [], true) || $role === 'admin') {
                    $pdo->prepare('UPDATE orders SET status=?, handled_by=? WHERE id=?')->execute([$status,(int)$currentUser['id'],$id]);
                    admin_log($currentUser,'update_order_status','orders',$id,$status);
                }
            }
        } elseif ($action === 'order_save' && in_array($role,['admin','staff'],true)) {
            $id=(int)$_POST['order_id'];
            $customer=trim((string)$_POST['customer_name']); $phone=trim((string)$_POST['phone']);
            $delivery=trim((string)$_POST['delivery_point']); $detail=trim((string)$_POST['delivery_detail']);
            $payment=trim((string)$_POST['payment_method']); $total=(int)$_POST['total_amount'];
            if ($id>0 && $customer!=='' && $phone!=='' && $delivery!=='' && $payment!=='' && $total>=0) {
                $pdo->prepare('UPDATE orders SET customer_name=?,phone=?,delivery_point=?,delivery_detail=?,payment_method=?,total_amount=? WHERE id=?')->execute([$customer,$phone,$delivery,$detail,$payment,$total,$id]);
                admin_log($currentUser,'edit_order','orders',$id,$customer);
            }
        } elseif ($action === 'payment_status' && in_array($role, ['admin','kasir'], true)) {
            $id=(int)$_POST['order_id']; $payment=(string)$_POST['payment_status'];
            if ($id>0 && in_array($payment,['Belum Dibayar','Sudah Dibayar','Dibatalkan'],true)) {
                $pdo->prepare('UPDATE orders SET payment_status=? WHERE id=?')->execute([$payment,$id]);
                admin_log($currentUser,'update_payment_status','orders',$id,$payment);
            }
        } elseif ($action === 'product_save' && in_array($role,['admin','staff'],true)) {
            $id=(int)($_POST['product_id']??0); $name=trim((string)$_POST['name']); $price=(int)$_POST['price']; $desc=trim((string)$_POST['description']); $active=isset($_POST['is_active'])?1:0;
            $image=(string)($_POST['existing_image']??'');

            if (isset($_FILES['image_file']) && is_uploaded_file($_FILES['image_file']['tmp_name'])) {
                $upload=$_FILES['image_file'];
                if (($upload['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK) throw new RuntimeException('Upload gambar gagal.');
                if (($upload['size']??0)<1 || ($upload['size']??0)>5242880) throw new RuntimeException('Ukuran gambar harus 1–5 MB.');

                $allowed=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp',IMAGETYPE_GIF=>'gif'];
                $type=@getimagesize($upload['tmp_name']);
                if (!$type || !isset($allowed[(int)$type[2]])) throw new RuntimeException('Format gambar harus JPG, PNG, GIF, atau WebP.');

                $directory=dirname(__DIR__).'/assets/img/products';
                if (!is_dir($directory)) mkdir($directory,0775,true);
                $extension=$allowed[(int)$type[2]];

                if (getenv('VERCEL') === '1') {
                    $image='data:image/'.$extension.';base64,'.base64_encode(file_get_contents($upload['tmp_name']));
                } else {
                    $fileName='product-'.date('YmdHis').'-'.bin2hex(random_bytes(5)).'.'.$extension;
                    $target=$directory.'/'.$fileName;
                    if (!move_uploaded_file($upload['tmp_name'],$target)) throw new RuntimeException('Gambar tidak dapat disimpan pada server.');
                    $image=$fileName;
                }
            }

            if ($name!=='' && $price>=0) {
                if ($id>0) {$pdo->prepare('UPDATE products SET name=?,price=?,description=?,image=?,is_active=? WHERE id=?')->execute([$name,$price,$desc,$image,$active,$id]);}
                else {
                    if ($image==='') $image='original.svg';
                    $pdo->prepare('INSERT INTO products (name,price,description,image,is_active) VALUES (?,?,?,?,?)')->execute([$name,$price,$desc,$image,$active]);
                    $id=(int)$pdo->lastInsertId();
                }
                admin_log($currentUser,$id?'update_product':'create_product','products',$id,$name);
            }
        } elseif ($action === 'product_delete' && $role==='admin') {
            $id=(int)$_POST['product_id'];
            $pdo->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([$id]);
            admin_log($currentUser,'delete_product','products',$id);
        } elseif ($action === 'feedback_delete' && in_array($role,['admin','staff'],true)) {
            $id=(int)$_POST['feedback_id']; $pdo->prepare('DELETE FROM feedbacks WHERE id=?')->execute([$id]);
            admin_log($currentUser,'delete_feedback','feedbacks',$id);
        } elseif ($action === 'user_save' && $role==='admin') {
            $id=(int)($_POST['user_id']??0); $username=strtolower(trim((string)$_POST['username'])); $full=trim((string)$_POST['full_name']); $userRole=(string)$_POST['role']; $password=(string)$_POST['password']; $active=isset($_POST['is_active'])?1:0;
            if ($username!=='' && $full!=='' && in_array($userRole,['admin','staff','kasir'],true)) {
                if ($id>0) {
                    $pdo->prepare('UPDATE app_users SET username=?,full_name=?,role=?,is_active=? WHERE id=?')->execute([$username,$full,$userRole,$active,$id]);
                    if ($password!=='' && strlen($password)>=8) $pdo->prepare('UPDATE app_users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
                } else if ($password!=='' && strlen($password)>=8) {
                    $pdo->prepare('INSERT INTO app_users (username,password_hash,full_name,role,is_active) VALUES (?,?,?,?,?)')->execute([$username,password_hash($password,PASSWORD_DEFAULT),$full,$userRole,$active]);
                    $id=(int)$pdo->lastInsertId();
                }
                admin_log($currentUser,'save_user','app_users',$id,$username);
            }
        } elseif ($action === 'user_delete' && $role==='admin') {
            $id=(int)$_POST['user_id']; if ($id!== (int)$currentUser['id']) {$pdo->prepare('UPDATE app_users SET is_active=0 WHERE id=?')->execute([$id]); admin_log($currentUser,'disable_user','app_users',$id);}
        } elseif ($action === 'order_delete' && $role==='admin') {
            $id=(int)$_POST['order_id'];
            $pdo->prepare('DELETE FROM orders WHERE id=?')->execute([$id]);
            admin_log($currentUser,'delete_order','orders',$id);
        }
        header('Location: '.app_url('/admin').'?ok=1'); exit;
    } catch (Throwable $e) { $pageError='Aksi gagal: '.e($e->getMessage()); }
}

try {
    $pdo=db();
    $orders=$pdo->query('SELECT o.*, u.full_name AS handler_name FROM orders o LEFT JOIN app_users u ON u.id=o.handled_by ORDER BY o.created_at DESC')->fetchAll();
    $products=$pdo->query('SELECT * FROM products ORDER BY id')->fetchAll();
    $feedbacks=$pdo->query('SELECT * FROM feedbacks ORDER BY created_at DESC')->fetchAll();
    $users=$role==='admin'?$pdo->query('SELECT id,username,full_name,role,is_active,last_login,created_at FROM app_users ORDER BY id')->fetchAll():[];
    $logs=$role==='admin'?$pdo->query('SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 100')->fetchAll():[];
    $newCount=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='Baru'")->fetchColumn();
    $processingCount=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='Diproses'")->fetchColumn();
    $completedCount=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status='Selesai'")->fetchColumn();
    $unpaidCount=(int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status='Belum Dibayar'")->fetchColumn();
    $todayRevenue=(int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'Dibatalkan' AND DATE(created_at)=CURDATE()")->fetchColumn();
} catch (Throwable $e) { http_response_code(503); die('Database belum terhubung atau migration role belum dijalankan.'); }

function optStatus($value,$status){echo $value===($status??'')?' selected':'';}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard — SATESEHAT</title><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin.css')) ?>"><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin-role.css')) ?>"><link rel="stylesheet" href="<?= e(app_asset('/assets/css/admin-polish.css')) ?>"></head><body class="dashboard"><nav class="admin-nav"><div class="container"><div class="brand"><span class="brand-mark">S</span><div><strong>SATESEHAT</strong><small><?= e(strtoupper($role)) ?> • <?= e($currentUser['full_name']) ?></small></div></div><div class="nav-actions"><span class="role-pill"><?= e(ucfirst($role)) ?></span><a href="<?= e(app_url('/admin?logout=1')) ?>">Keluar</a></div></div></nav><main class="container"><section class="stats"><div class="stat"><span>Pesanan Baru</span><strong><?= $newCount ?></strong></div><div class="stat"><span>Proses</span><strong><?= $processingCount ?></strong></div><div class="stat"><span>Selesai</span><strong><?= $completedCount ?></strong></div><div class="stat"><span>Belum Dibayar</span><strong><?= $unpaidCount ?></strong></div><div class="stat"><span>Pendapatan Hari Ini</span><strong><?= rupiah($todayRevenue) ?></strong></div></section><?php if(!empty($pageError)): ?><p class="page-error"><?=e($pageError)?></p><?php endif; ?>
<div class="tabs"><button type="button" class="tab active" data-tab="orders">Pesanan</button><button type="button" class="tab" data-tab="products">Produk</button><button type="button" class="tab" data-tab="feedback">Masukan</button><?php if($role==='admin'): ?><button type="button" class="tab" data-tab="users">Pengguna</button><button type="button" class="tab" data-tab="logs">Log</button><?php endif; ?></div>
<section class="panel tab-panel active" id="orders"><div class="panel-head"><div><span class="panel-kicker">Operasional</span><h2>Daftar Pesanan</h2></div><div class="order-toolbar"><input id="orderSearch" type="search" placeholder="Cari kode, nama, WhatsApp..."><select id="orderStatusFilter"><option value="">Semua status</option><option>Baru</option><option>Diproses</option><option>Selesai</option><option>Dibatalkan</option></select><select id="paymentStatusFilter"><option value="">Semua pembayaran</option><option>Belum Dibayar</option><option>Sudah Dibayar</option><option>Dibatalkan</option></select></div></div><div class="table-wrap"><table id="orderTable"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Antar</th><th>Pembayaran</th><th>Total</th><th>Status Pesanan</th><th>Status Bayar</th><th>Waktu</th><th>Aksi</th></tr></thead><tbody><?php foreach($orders as $o): ?><tr data-order-status="<?=e($o['status'])?>" data-payment-status="<?=e($o['payment_status'])?>" data-search="<?=e(strtolower($o['order_code'].' '.$o['customer_name'].' '.$o['phone'].' '.$o['delivery_point']))?>"><td><b><?=e($o['order_code'])?></b></td><td><?=e($o['customer_name'])?><br><small><?=e($o['phone'])?></small></td><td><?=e($o['delivery_point'])?></td><td><?=e($o['payment_method'])?></td><td><strong><?=rupiah((int)$o['total_amount'])?></strong></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="<?=$o['id']?>"><select class="status status-<?=strtolower(e($o['status']))?>" name="status" onchange="this.form.submit()"><?php foreach(['Baru','Diproses','Selesai','Dibatalkan'] as $s): ?><option<?=optStatus($s,$o['status'])?>><?=e($s)?></option><?php endforeach; ?></select></form></td><td><?php if(in_array($role,['admin','kasir'],true)): ?><form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="payment_status"><input type="hidden" name="order_id" value="<?=$o['id']?>"><select class="status" name="payment_status" onchange="this.form.submit()"><?php foreach(['Belum Dibayar','Sudah Dibayar','Dibatalkan'] as $p): ?><option<?=optStatus($p,$o['payment_status'])?>><?=e($p)?></option><?php endforeach; ?></select></form><?php else: ?><span class="payment-badge"><?=e($o['payment_status'])?></span><?php endif; ?></td><td><small><?=e($o['created_at'])?><br><?=e($o['handler_name']?:'-')?></small></td><td><div class="table-actions"><?php if(in_array($role,['admin','staff'],true)): ?><button type="button" class="table-action" onclick='openOrder(<?=json_encode($o,JSON_HEX_APOS|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT)?>)'>Edit</button><?php endif; ?><?php if($role==='admin'): ?><form method="post" onsubmit="return confirm('Hapus pesanan ini beserta itemnya?')"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="order_delete"><input type="hidden" name="order_id" value="<?=$o['id']?>"><button class="table-action danger">Hapus</button></form><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="panel tab-panel" id="products"><div class="panel-head"><h2>Katalog Produk</h2><?php if(in_array($role,['admin','staff'],true)): ?><button type="button" class="button" onclick="openProduct()">+ Produk</button><?php endif; ?></div><div class="product-admin-grid"><?php foreach($products as $p): ?><article class="product-admin"><img class="product-admin-card-image" src="<?=e(product_image_url((string)$p['image']))?>" alt="<?=e($p['name'])?>"><div><b><?=e($p['name'])?></b><span><?=rupiah((int)$p['price'])?></span><small><?=e($p['is_active']?'Aktif':'Nonaktif')?></small></div><?php if(in_array($role,['admin','staff'],true)): ?><button type="button" onclick='openProduct(<?=json_encode($p,JSON_HEX_APOS|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT)?>)'>Edit</button><?php endif; ?></article><?php endforeach; ?></div></section>
<section class="panel tab-panel" id="feedback"><div class="panel-head"><h2>Masukan Pelanggan</h2></div><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Pesan</th><th>Waktu</th><?php if(in_array($role,['admin','staff'],true)): ?><th>Aksi</th><?php endif; ?></tr></thead><tbody><?php foreach($feedbacks as $f): ?><tr><td><?=e($f['customer_name']?:'Anonim')?></td><td><?=e($f['message'])?></td><td><?=e($f['created_at'])?></td><?php if(in_array($role,['admin','staff'],true)): ?><td><form method="post" onsubmit="return confirm('Hapus masukan ini?')"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="feedback_delete"><input type="hidden" name="feedback_id" value="<?=$f['id']?>"><button class="danger-link">Hapus</button></form></td><?php endif; ?></tr><?php endforeach; ?></tbody></table></div></section>
<?php if($role==='admin'): ?><section class="panel tab-panel" id="users"><div class="panel-head"><h2>Akun Pengguna</h2><button type="button" class="button" onclick="openUser()">+ Pengguna</button></div><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Status</th><th>Login Terakhir</th><th>Aksi</th></tr></thead><tbody><?php foreach($users as $u): ?><tr><td><?=e($u['full_name'])?></td><td><?=e($u['username'])?></td><td><?=e(ucfirst($u['role']))?></td><td><?=e($u['is_active']?'Aktif':'Nonaktif')?></td><td><?=e($u['last_login']?:'-')?></td><td><button type="button" class="danger-link" onclick='openUser(<?=json_encode($u,JSON_HEX_APOS|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_QUOT)?>)'>Edit</button></td></tr><?php endforeach; ?></tbody></table></div></section><section class="panel tab-panel" id="logs"><div class="panel-head"><h2>Audit Log</h2></div><div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Entitas</th><th>Detail</th><th>IP</th></tr></thead><tbody><?php foreach($logs as $l): ?><tr><td><?=e($l['created_at'])?></td><td><?=e($l['username'])?></td><td><?=e($l['action'])?></td><td><?=e($l['entity'])?></td><td><?=e($l['details'])?></td><td><?=e($l['ip_address'])?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?></main>
<dialog id="productDialog"><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="product_save"><input type="hidden" name="product_id" id="productId"><input type="hidden" name="existing_image" id="existingImage"><h3 id="productTitle">Produk</h3><label>Nama<input name="name" id="productName" required></label><label>Harga<input type="number" name="price" id="productPrice" min="0" required></label><label>Deskripsi<textarea name="description" id="productDescription"></textarea></label><label>Gambar Produk<input type="file" name="image_file" id="productImageFile" accept="image/jpeg,image/png,image/webp,image/gif"><small>JPG, PNG, WebP, atau GIF — maksimal 5 MB</small></label><div class="product-preview" id="productPreviewWrap"><img id="productImagePreview" alt="Preview gambar produk"></div><label class="check"><input type="checkbox" name="is_active" id="productActive"> Produk aktif</label><div class="dialog-actions"><button type="button" class="button secondary" onclick="productDialog.close()">Batal</button><button class="button">Simpan</button></div></form></dialog>
<dialog id="userDialog"><form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="user_save"><input type="hidden" name="user_id" id="userId"><h3 id="userTitle">Pengguna</h3><label>Nama Lengkap<input name="full_name" id="userFull" required></label><label>Username<input name="username" id="userName" required></label><label>Password <small>(minimal 8 karakter)</small><input type="password" name="password" id="userPassword"></label><label>Role<select name="role" id="userRole"><option value="admin">Admin</option><option value="staff">Staff</option><option value="kasir">Kasir</option></select></label><label class="check"><input type="checkbox" name="is_active" id="userActive"> Akun aktif</label><div class="dialog-actions"><button type="button" class="button secondary" onclick="userDialog.close()">Batal</button><button class="button">Simpan</button></div></form></dialog>
<dialog id="orderDialog"><form method="post"><input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="action" value="order_save"><input type="hidden" name="order_id" id="orderId"><h3>Edit Pesanan</h3><label>Nama Pelanggan<input name="customer_name" id="orderCustomer" required></label><label>Nomor WhatsApp<input name="phone" id="orderPhone" required></label><label>Titik Antar<input name="delivery_point" id="orderDelivery" required></label><label>Detail Lokasi<input name="delivery_detail" id="orderDetail"></label><label>Metode Pembayaran<input name="payment_method" id="orderPayment" required></label><label>Total Pesanan<input type="number" name="total_amount" id="orderTotal" min="0" required></label><div class="dialog-actions"><button type="button" class="button secondary" onclick="orderDialog.close()">Batal</button><button class="button">Simpan</button></div></form></dialog>
<script>
const tabs=document.querySelectorAll('.tab'),panels=document.querySelectorAll('.tab-panel');
tabs.forEach(tab=>tab.addEventListener('click',()=>{
  tabs.forEach(item=>item.classList.remove('active'));
  panels.forEach(panel=>panel.classList.remove('active'));
  tab.classList.add('active');
  document.getElementById(tab.dataset.tab)?.classList.add('active');
}));

function filterOrders(){
  const query=(document.getElementById('orderSearch')?.value||'').toLowerCase().trim();
  const orderStatus=document.getElementById('orderStatusFilter')?.value||'';
  const paymentStatus=document.getElementById('paymentStatusFilter')?.value||'';
  document.querySelectorAll('#orderTable tbody tr').forEach(row=>{
    const matchesSearch=!query||row.dataset.search.includes(query);
    const matchesOrder=!orderStatus||row.dataset.orderStatus===orderStatus;
    const matchesPayment=!paymentStatus||row.dataset.paymentStatus===paymentStatus;
    row.hidden=!(matchesSearch&&matchesOrder&&matchesPayment);
  });
}
['orderSearch','orderStatusFilter','paymentStatusFilter'].forEach(id=>document.getElementById(id)?.addEventListener(id==='orderSearch'?'input':'change',filterOrders));

function openOrder(order){
  orderDialog.showModal();
  orderId.value=order.id||'';
  orderCustomer.value=order.customer_name||'';
  orderPhone.value=order.phone||'';
  orderDelivery.value=order.delivery_point||'';
  orderDetail.value=order.delivery_detail||'';
  orderPayment.value=order.payment_method||'';
  orderTotal.value=order.total_amount||0;
}
function openProduct(product){
  productDialog.showModal();
  productId.value=product?.id||'';
  productTitle.textContent=product?'Edit Produk':'Tambah Produk';
  productName.value=product?.name||'';
  productPrice.value=product?.price||'';
  productDescription.value=product?.description||'';
  existingImage.value=product?.image||'';
  productActive.checked=product?product.is_active==1:true;
  const imagePreview=document.getElementById('productImagePreview');
  const previewWrap=document.getElementById('productPreviewWrap');
  if (product?.image) {
    imagePreview.src=String(product.image).startsWith('data:image/')?product.image:'<?= e(app_asset('/assets/img/products/')) ?>'+encodeURIComponent(product.image);
    previewWrap.style.display='block';
  } else {
    imagePreview.src=''; previewWrap.style.display='none';
  }
}
const productImageFile=document.getElementById('productImageFile');
productImageFile?.addEventListener('change',function(){
  const file=this.files?.[0];
  if (!file) return;
  if (file.size>5242880) { alert('Ukuran gambar maksimal 5 MB.'); this.value=''; return; }
  const preview=document.getElementById('productImagePreview');
  preview.src=URL.createObjectURL(file);
  preview.parentElement.style.display='block';
});
function openUser(user){
  userDialog.showModal();
  userId.value=user?.id||'';
  userTitle.textContent=user?'Edit Pengguna':'Tambah Pengguna';
  userFull.value=user?.full_name||'';
  userName.value=user?.username||'';
  userPassword.value='';
  userRole.value=user?.role||'staff';
  userActive.checked=user?user.is_active==1:true;
}
</script></body></html>
