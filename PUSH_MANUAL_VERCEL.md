# Perbaikan Vercel — Push Manual

Masalah sebelumnya: aplikasi ada di folder `SATESEHAT/`, sehingga konfigurasi `vercel.json` tidak berada di root repository GitHub.

Perbaikan sudah diterapkan di workspace ini: seluruh file aplikasi sekarang ada langsung di root project.

## Langkah push

1. Login GitHub sebagai pemilik repository `Adit-Demon` melalui VS Code.
2. Buka folder project ini di Source Control.
3. Jalankan terminal dari folder project:

```bash
git init
git add .
git commit -m "Fix Vercel PHP deployment"
git branch -M main
git remote remove origin
git remote add origin https://github.com/Adit-Demon/satesehat.git
git push -f origin main
```

Catatan: `git push -f` diperlukan jika repository GitHub masih menyimpan versi lama dalam struktur folder `SATESEHAT/`.

## Setelah push

1. Masuk ke dashboard Vercel.
2. Pilih project `satesehatt`.
3. Pastikan **Root Directory** kosong atau `.`.
4. Pastikan framework preset `Other`.
5. Tambahkan Environment Variables database jika belum ada.
6. Klik **Redeploy** pada deployment terbaru.

Jika muncul halaman download PHP, pastikan deployment memakai commit terbaru dan ulangi **Redeploy** tanpa cache.
