# Deploy SATESEHAT ke Vercel

## 1. Siapkan database online
Database XAMPP tidak dapat diakses dari Vercel. Gunakan MySQL/MariaDB online, misalnya TiDB Cloud, Railway, Aiven, atau provider lain yang mengizinkan koneksi internet.

1. Buat database baru.
2. Import `database/satesehat-cloud.sql` melalui SQL Console/provider database. Jangan mengimport versi lokal yang berisi `CREATE DATABASE` dan `USE` jika provider membatasi hak tersebut.
3. Catat host, port, nama database, username, dan password.

## 2. Unggah project ke GitHub
```bash
git init
git add .
git commit -m "Siapkan deploy SATESEHAT"
git branch -M main
git remote add origin https://github.com/Adit-Demon/satesehat
git push -u origin main
```

Pastikan `.env` tidak ikut terunggah. File tersebut sudah dilindungi oleh `.gitignore`.

## 3. Import project ke Vercel
1. Buka https://vercel.com/new.
2. Pilih repository SATESEHAT.
3. Pilih Framework Preset **Other**.
4. Deploy.

## 4. Tambahkan Environment Variables
Di Vercel: Project → Settings → Environment Variables, tambahkan:

- `DB_HOST`
- `DB_PORT` (biasanya `3306`)
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `DB_SSL=true/false` jika provider membutuhkan koneksi SSL
- `DB_SSL_CA`, `DB_SSL_CERT`, dan `DB_SSL_KEY` jika sertifikat dipersyaratkan
- `APP_WHATSAPP` dengan format kode negara tanpa `+`, misalnya `6281234567890`
- `APP_INSTAGRAM`
- `APP_TIKTOK`
- `APP_GOOGLE_FORM` (boleh dikosongkan)
- `ADMIN_PASSWORD` dengan password kuat
- `APP_QRIS` (URL atau informasi QRIS, boleh dikosongkan)
- `APP_BANK`
- `APP_EWALLET`
- `IMGBB_API_KEY` (ambil API key gratis dari https://api.imgbb.com/)

Centang Production, Preview, dan Development lalu lakukan redeploy.

## 5. Uji website
- Beranda: `https://domain-vercel.vercel.app/`
- Admin: `https://domain-vercel.vercel.app/admin`
- API pesanan: `https://domain-vercel.vercel.app/api/order_create.php`

Admin akan meminta `ADMIN_PASSWORD`. Login menggunakan cookie selama 8 jam dan tidak bergantung pada session server Vercel.

## 6. Aktifkan akses Admin, Staff, dan Kasir

1. Jalankan migration `database/2026-11-28-role-access.sql` melalui SQL Console database.
2. Pastikan environment variable `ADMIN_PASSWORD` sudah diisi dengan password kuat.
3. Buka `/admin`.
4. Login pertama menggunakan:
   - Username: `admin`
   - Password: nilai `ADMIN_PASSWORD`
5. Setelah login sebagai Admin, buka tab **Pengguna** untuk membuat akun Staff atau Kasir dan mengubah password.

Hak akses bawaan:
- `admin`: seluruh fitur, akun pengguna, produk, pesanan, status pembayaran, masukan, dan audit log.
- `staff`: mengelola produk dan masukan, serta memperbarui status pesanan.
- `kasir`: memperbarui status pesanan dan status pembayaran, tanpa mengelola produk atau akun pengguna.

Pengelolaan dilakukan melalui dashboard, bukan SQL bebas, agar setiap perubahan penting tercatat pada audit log.

## Catatan penting
- Pastikan provider database mengizinkan koneksi dari jaringan internet/Vercel.
- Beberapa provider membutuhkan host SSL atau port khusus; sesuaikan variabel `DB_*` dengan data dashboard provider.
- Jangan gunakan password database atau password admin yang mudah ditebak.

## Konfigurasi upload gambar produk
1. Buat account ImgBB dan ambil API key pada https://api.imgbb.com/.
2. Tambahkan `IMGBB_API_KEY` ke Environment Variables Vercel.
3. Upload baru produk akan disimpan ke ImgBB; gambar lama yang berupa nama file lokal tetap dapat ditampilkan.
