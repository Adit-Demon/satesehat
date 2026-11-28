<?php $app = $app ?? require __DIR__ . '/../config/app.php'; ?>
<footer id="kontak">
  <div class="container footer-grid">
    <div><div class="brand footer-brand"><img src="<?= e(app_url('/assets/img/logo.svg')) ?>" alt=""><span>SATESEHAT</span></div><p>Segarnya buah dalam satu tusukan, dibuat fresh untuk menemani hari kamu.</p></div>
    <div><h3>Menu Cepat</h3><a href="#menu">Katalog Produk</a><a href="#cara">Cara Pemesanan</a><a href="#pesan">Pesan Sekarang</a></div>
    <div><h3>Ikuti Kami</h3><a href="<?= e($app['instagram']) ?>" target="_blank" rel="noopener">Instagram</a><a href="<?= e($app['tiktok']) ?>" target="_blank" rel="noopener">TikTok</a><a href="https://wa.me/<?= e($app['whatsapp']) ?>" target="_blank" rel="noopener">WhatsApp</a></div>
  </div>
  <div class="container copyright">© <?= date('Y') ?> SATESEHAT. Semua rasa segar milikmu.</div>
</footer>
<a class="sticky-mobile-order" href="#pesan">Pesan Sekarang • WhatsApp</a>
<script src="<?= e(app_url('/assets/js/main.js')) ?>"></script>
<script src="<?= e(app_url('/assets/js/cart.js')) ?>"></script>
</body>
</html>
