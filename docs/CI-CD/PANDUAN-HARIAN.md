# Cara memakai CI setiap hari

## Perubahan fitur umum

Mulai dari main yang sudah diperbarui dan working tree yang sudah ditinjau:

```bash
git switch main
git pull --ff-only origin main
git switch -c feat/nama-perubahan
```

Edit kode, jalankan tes, lalu commit file yang dimaksud secara eksplisit. Hindari `git add .` jika masih ada perubahan pribadi/berkas hosting.

```bash
php tools/ci.php all
# Setelah hasilnya baik:
git add path/file-yang-diubah
git commit -m "Jelaskan perubahan konkret"
git push -u origin feat/nama-perubahan
```

Di GitHub buka Pull Request dari branch fitur menuju main. Template PR muncul otomatis. Tunggu **CI passed**, tinjau diff dan tampilan, lalu merge. Main yang lolos CI **belum berarti hosting sudah diperbarui**; backup dan deployment SSH tetap langkah terpisah.

## Perubahan PO khusus staging

Buat branch fitur dari staging dan Pull Request kembali ke staging. CI menjalankan tes umum serta MariaDB+PO dengan provider tiruan. Jangan menggabungkan branch PO ke main. Untuk perubahan umum yang dibutuhkan keduanya, pindahkan hanya commit bersama yang sudah ditinjau dan uji lagi di branch tujuan.

## Perintah lokal

Jalankan dari root repository pada komputer pengembangan, bukan SSH produksi:

```bash
php tools/ci.php lint
php tools/ci.php php
php tools/ci.php javascript
php tools/ci.php all
```

Butuh Git, PHP CLI dengan `curl, dom, fileinfo, gd, mbstring, openssl, pcntl, posix, simplexml`, dan Node. `pdo_mysql` diperlukan untuk PO. Ekstensi GD harus mendukung JPEG/PNG/WebP. Tidak perlu npm install atau composer install.

Log detail ditulis ke folder sementara yang tercetak di akhir. `CI_LOG_DIR` bisa diarahkan ke folder di luar webroot jika ingin menahan log lebih lama. Runner mengembalikan exit code nonnol ketika ada kegagalan; `SKIP` hanya untuk tes SEO opsional yang memang belum ada pada garis kode branch lama. Tes inti yang hilang akan gagal.

### PO lokal — hanya database uji sekali pakai

Di checkout yang memiliki tes PO:

```bash
PO_TEST_DSN='mysql:host=127.0.0.1;port=3306;charset=utf8mb4' \
PO_TEST_USER='root' \
PO_TEST_PASSWORD='PASSWORD_DATABASE_UJI_LOKAL' \
php tools/ci.php po
```

Gunakan instance yang benar-benar terisolasi dan izin membuat/menghapus database uji. Alamat localhost saja tidak membuktikan aman jika Anda membuat tunnel ke produksi; **jangan arahkan tunnel atau konfigurasi ini ke database hosting**. Test tidak membutuhkan token Midtrans/Fonnte asli dan tidak mengirim WhatsApp sungguhan.

### Apache lokal

```bash
php tools/ci.php routing
```

Tes asli membaca `APACHE_BINARY`, `APACHE_MODULE_DIR`, `PHP_CGI_BINARY`. Default disiapkan untuk macOS. Jalankan hanya jika Apache/modul/PHP CGI yang sesuai tersedia. CI Ubuntu fase ini belum menjalankan kelompok ini; deployment Hostinger tetap memerlukan smoke test rewrite, header dan isolasi staging.

## Setelah merge

1. Pastikan run push pada branch tujuan juga hijau.
2. Backup di luar `public_html` sebelum pull hosting.
3. Jalankan prosedur deployment proyek yang menjaga JSON CMS, gambar unggahan dan direktori privat.
4. Periksa halaman publik, admin, serta PO sandbox bila yang dirilis staging.

Fase ini tidak memerlukan impor database atau migrasi aplikasi karena hanya menambah infrastruktur pemeriksaan dan memperbarui fixture tes.
