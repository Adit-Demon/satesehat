# Deploy SATESEHAT ke Vercel

## 1. Siapkan database online
Database XAMPP tidak dapat diakses dari Vercel. Gunakan MySQL/MariaDB online, misalnya Railway, Aiven, atau Clever Cloud.

1. Buat database baru.
2. Import isi `database/satesehat.sql` melalui SQL Console/provider database.
3. Catat host, port, nama database, username, dan password.

## 2. Unggah project ke GitHub
```bash
git init
git add .
git commit -m "Deploy SATESEHAT"
git branch -M main
git remote add origin https://github.com/USERNAME/NAMA-REPO.git
git push -u origin main
```

## 3. Import project ke Vercel
1. Buka https://vercel.com/new
2. Pilih repository SATESEHAT.
3. Framework Preset pilih **Other**.
4. Deploy.

## 4. Tambahkan Environment Variables
Di Vercel: Project → Settings → Environment Variables, tambahkan:

- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `APP_WHATSAPP`
- `APP_INSTAGRAM`
- `APP_TIKTOK`
- `ADMIN_PASSWORD`

Centang Production, Preview, dan Development lalu redeploy.

## 5. Uji website
- Beranda: `https://domain-vercel.vercel.app/`
- Admin: `https://domain-vercel.vercel.app/admin`

Admin akan meminta `ADMIN_PASSWORD`.

## Catatan penting
- Jangan gunakan password database atau password admin yang mudah ditebak.
- Pastikan provider database mengizinkan koneksi dari jaringan internet/Vercel.
- `APP_WHATSAPP` harus memakai format kode negara tanpa tanda `+`, misalnya `6281234567890`.
