<?php
require_once __DIR__ . '/includes/helpers.php';
$app = require __DIR__ . '/config/app.php';

$products = [];
$dbStatus = 'online';
try {
    $products = db()->query("SELECT * FROM products WHERE is_active = 1 ORDER BY id")->fetchAll();
} catch (Throwable $e) {
    $dbStatus = 'offline';
    $products = [
        ['id'=>1,'name'=>'Original','price'=>14500,'description'=>'Campuran pepaya, melon, semangka, buah naga, dan nanas segar.','image'=>'original.svg'],
        ['id'=>2,'name'=>'Rujak','price'=>15500,'description'=>'Buah segar dengan saus rujak manis-pedas khas SATESEHAT.','image'=>'rujak.svg'],
        ['id'=>3,'name'=>'Saus Keju','price'=>20500,'description'=>'Buah segar dengan saus keju creamy yang gurih dan lezat.','image'=>'saus-keju.svg'],
    ];
}
require __DIR__ . '/includes/header.php';
?>
<main id="main-content" tabindex="-1"><span id="top" aria-hidden="true"></span>
  <section class="hero">
    <div class="container hero-grid">
      <div class="hero-copy">
        <div class="eyebrow">🌿 Camilan Segar Anak Kampus</div>
        <h1>Buah Segar,<br><span>Lebih Seru Digigit.</span></h1>
        <p>Nikmati buah segar pilihan dalam bentuk sate buah yang praktis dibawa, mudah dinikmati, dan pas untuk teman belajar maupun nongkrong.</p>
        <div class="hero-actions"><a class="btn btn-primary" href="#menu">Pesan Sekarang <span>→</span></a><a class="btn btn-soft" href="#tentang">Kenali SATESEHAT</a></div>
        <div class="hero-proof"><b>Fresh Daily</b><i></i><b>Murah & Praktis</b><i></i><b>COD Area Kampus</b></div>
      </div>
      <div class="hero-art">
        <div class="blob"></div>
        <img src="<?= e(app_url('/assets/img/products/original.svg')) ?>" alt="Sate buah segar SATESEHAT">
        <div class="float-card float-one"><span>🌿</span><div><b>Buah Segar</b><small>Segar setiap hari</small></div></div>
        <div class="float-card float-two"><span>✓</span><div><b>Kualitas Higienis</b><small>Praktis & aman dibawa</small></div></div>
      </div>
    </div>
  </section>

  <section class="about-section" id="tentang">
    <div class="container about-grid">
      <div class="about-copy">
        <span class="section-kicker-pill">Tentang Kami</span>
        <h2>SATESEHAT:<br>Inovasi Camilan Buah Segar</h2>
        <p>SATESEHAT adalah bisnis camilan buah sehat yang menyajikan buah pilihan segar dalam bentuk tusuk atau cup praktis. Dirancang untuk kegiatan kampus, sekolah, dan aktivitas harian.</p>
        <div class="vision-grid">
          <article class="vision-card"><span>🌿</span><h3>Visi</h3><p>Menjadi camilan buah sehat pilihan mahasiswa Kota Malang.</p></article>
          <article class="vision-card"><span>🎯</span><h3>Misi</h3><p>Hadir dengan rasa lezat, higienis, praktis, dan terjangkau.</p></article>
        </div>
        <div class="cta-banner"><p><b>Kenali Lebih Lengkap</b><small>Pesan camilan segar untuk kegiatanmu.</small></p><a class="btn" href="#menu">Lihat Menu →</a></div>
      </div>
      <div class="about-visual">
        <img src="<?= e(app_url('/assets/img/products/original.svg')) ?>" alt="Pilihan buah segar SATESEHAT">
      </div>
    </div>
  </section>

  <section class="menu-section" id="menu">
    <div class="container">
      <div class="section-heading"><div><span class="kicker">Varian Favorit</span><h2>Pilih Rasa, Siap Temani Harimu</h2></div><p>Tiga pilihan buah segar dengan rasa khas SATESEHAT—tinggal pilih yang paling kamu suka.</p></div>
      <div class="product-grid">
        <?php foreach ($products as $index => $product): ?>
        <article class="product-card">
          <div class="product-image"><span class="badge"><?= $index === 2 ? 'TERLARIS' : 'FRESH' ?></span><img src="<?= e(product_image_url((string)($product['image'] ?? ''))) ?>" alt="Sate Buah <?= e($product['name']) ?>"></div>
          <div class="product-body">
            <h3>Fruit Mix <?= e($product['name']) ?></h3>
            <p><?= e($product['description']) ?></p>
            <div class="product-footer"><strong><?= rupiah((int)$product['price']) ?></strong><div class="quantity" data-id="<?= (int)$product['id'] ?>" data-name="<?= e($product['name']) ?>" data-price="<?= (int)$product['price'] ?>"><button type="button" class="qty-minus" aria-label="Kurangi">−</button><input type="number" class="qty-input" value="0" min="0" max="99" aria-label="Jumlah <?= e($product['name']) ?>"><button type="button" class="qty-plus" aria-label="Tambah">+</button></div></div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="benefits" id="keunggulan">
    <div class="container"><div class="section-heading centered"><div><span class="kicker">KENAPA SATESEHAT?</span><h2>Sekali Rasa, Langsung Fresh</h2></div></div>
      <div class="benefit-grid">
        <div class="benefit"><div class="benefit-icon">🍉</div><h3>Buah Pilihan</h3><p>Pepaya, melon, semangka, buah naga, dan nanas yang dipilih segar.</p></div>
        <div class="benefit"><div class="benefit-icon">🧼</div><h3>Higienis</h3><p>Dipotong dan dikemas dengan menjaga kebersihan.</p></div>
        <div class="benefit"><div class="benefit-icon">🎒</div><h3>Praktis Dibawa</h3><p>Cocok untuk isi kuliah, nongkrong, atau oleh-oleh teman.</p></div>
        <div class="benefit"><div class="benefit-icon">💸</div><h3>Harga Mahasiswa</h3><p>Rasa segar dengan harga terjangkau mulai Rp14.500.</p></div>
      </div>
    </div>
  </section>

  <section class="steps" id="cara"><div class="container"><div class="section-heading centered"><div><span class="kicker">CARANYA MUDAH</span><h2>Pesan Sekarang, Tinggal Santai</h2></div></div><div class="step-grid"><div class="step"><span>1</span><h3>Pilih Varian</h3><p>Cari rasa favoritmu.</p></div><div class="step-line"></div><div class="step"><span>2</span><h3>Tentukan Jumlah</h3><p>Tambah sesuai kebutuhan.</p></div><div class="step-line"></div><div class="step"><span>3</span><h3>Isi Data Singkat</h3><p>Masukkan area dan pembayaran.</p></div><div class="step-line"></div><div class="step"><span>4</span><h3>Kirim ke WhatsApp</h3><p>Pesanan siap dikonfirmasi.</p></div></div></div></section>

  <section class="order-section" id="pesan"><div class="container order-grid">
    <div class="order-intro"><span class="kicker">CHECKOUT CEPAT</span><h2>Pesan Sekarang,<br><span>Segarnya Menyusul!</span></h2><p>Pilih produk favoritmu dan data pesanan akan masuk ke WhatsApp admin secara otomatis.</p>
      <div class="payment-box"><h3>Metode Pembayaran</h3><div class="payment-list"><span>QRIS</span><span>Transfer</span><span>E-Wallet</span><span>COD</span></div><small><?= $app['payment_qris'] ? 'QRIS tersedia saat admin mengirim konfirmasi.' : 'QRIS/rekening dikirim oleh admin saat pesanan dikonfirmasi.' ?></small></div>
    </div>
    <form id="orderForm" class="order-card">
      <h3>Formulir Pesanan</h3><div class="cart-summary" id="cartSummary"><p>Belum ada produk dipilih.</p></div>
      <input type="hidden" name="items" id="itemsInput">
      <label>Nama Lengkap<input name="customer_name" required placeholder="Contoh: Aulia Putri"></label>
      <label>Nomor WhatsApp<input name="phone" type="tel" required placeholder="08xxxxxxxxxx"></label>
      <label>Titik Antar / Kampus<select name="delivery_point" required><option value="">Pilih area</option><option>UM (Universitas Negeri Malang)</option><option>UB (Universitas Brawijaya)</option><option>UIN Malang</option><option>UNISMA</option><option>UMM</option><option>Area Kampus Lainnya</option><option>Ambil Langsung</option></select></label>
      <label>Detail Lokasi <small>(opsional)</small><input name="delivery_detail" placeholder="Nama gedung, kos, atau patokan"></label>
      <label>Metode Pembayaran<select name="payment_method" required><option value="">Pilih pembayaran</option><option>QRIS</option><option>Transfer Bank</option><option>E-Wallet</option><option>COD</option></select></label>
      <div class="total-row"><span>Total Pesanan</span><strong id="grandTotal">Rp0</strong></div>
      <button type="submit" class="btn btn-checkout" id="checkoutBtn" disabled>Pesan Sekarang via WhatsApp <span>↗</span></button>
      <?php if ($dbStatus === 'offline'): ?><p class="db-warning">Mode demo: database belum terhubung.</p><?php endif; ?>
    </form>
  </div></section>

  <section class="tracking-section" id="lacak">
    <div class="container tracking-inner">
      <div>
        <span class="kicker">LACAK PESANAN</span>
        <h2>Cek Status Pesanan</h2>
        <p>Masukkan kode pesanan dan nomor WhatsApp yang digunakan saat checkout.</p>
      </div>
      <form id="trackingForm" class="tracking-form">
        <input name="code" required placeholder="Kode pesanan (SSH-...)" pattern="SSH-[0-9]{6}-[A-Z0-9]{8}" aria-label="Kode pesanan">
        <input name="phone" type="tel" required placeholder="Nomor WhatsApp" aria-label="Nomor WhatsApp">
        <button type="submit" class="btn btn-primary">Lacak Pesanan</button>
      </form>
      <div id="trackingResult" class="tracking-result" aria-live="polite"></div>
    </div>
  </section>

  <section class="feedback"><div class="container feedback-inner"><div><span class="kicker">SUARA PELANGGAN</span><h2>Masukanmu Berarti</h2><p>Ceritakan pengalamanmu agar SATESEHAT makin segar.</p></div><form id="feedbackForm" class="feedback-form"><input name="customer_name" placeholder="Nama (opsional)"><textarea name="message" required placeholder="Tulis masukan atau keluhan..."></textarea><button type="submit" class="btn btn-primary">Kirim Masukan</button></form></div></section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
