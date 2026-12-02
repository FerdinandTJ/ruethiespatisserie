# CI/CD Ruethies — mulai dari CI

Implementasi tahap pertama: **CI otomatis, deployment tetap manual**. Tidak ada kredensial hosting, deploy otomatis, publikasi konten, atau perubahan data produksi dalam workflow ini.

CI (*Continuous Integration*) memeriksa perubahan kode. CD (*Continuous Delivery/Deployment*) mengirim versi yang sudah diuji ke server. Fase ini sengaja berhenti pada CI agar alurnya bisa dipelajari sebelum memberi GitHub akses ke hosting.

Status terbaru: [aktivasi GitHub dan aturan branch](STATUS.md).

## Urutan belajar

1. [Aktifkan Actions dan aturan repository](SETUP-GITHUB.md).
2. [Jalankan secara lokal dan pakai setiap hari](PANDUAN-HARIAN.md).
3. [Baca kegagalan, cakupan tes, dan keterbatasan](TROUBLESHOOTING.md).
4. [Rencana deployment otomatis tahap berikutnya](RENCANA-CD.md).

```mermaid
flowchart LR
    A[Branch fitur] --> B[Pull Request ke main atau staging]
    B --> C[CI: sintaks, PHP, JavaScript]
    B --> D[Jika staging: PO dengan MariaDB sementara]
    C --> E[CI passed]
    D --> E
    E --> F[Tinjau lalu merge]
    F --> G[Backup dan deployment manual lewat SSH]
```

## File implementasi

| File | Fungsi |
|---|---|
| `.github/workflows/ci.yml` | Push/PR ke main dan staging, serta Run workflow manual |
| `tools/ci.php` | Perintah tes yang sama untuk lokal dan GitHub |
| `.github/pull_request_template.md` | Catatan perubahan, pemeriksaan dan penerapan |
| `.github/dependabot.yml` | Usulan update mingguan action melalui PR; tidak auto-merge |

Workflow memakai Ubuntu 24.04, PHP 8.3 (mengikuti hosting), dan Node 24 untuk tes JavaScript. Tidak menginstal framework, Composer/npm package website atau proses build baru. Action dikunci ke commit SHA yang diverifikasi, bukan tag bergerak; Dependabot mengusulkan pembaruannya.

## Apa yang diperiksa?

| Kelompok | Cakupan |
|---|---|
| `lint` | Sintaks PHP/JS/CJS dan JSON yang dilacak Git |
| `php` | CMS, kategori, foto, FAQ, artikel/editor/terjemahan, keamanan autentikasi/CSRF/sesi/rate limit, log, SEO HTML/sitemap/cache |
| `javascript` | Semua fixture `tests/*.cjs`: WhatsApp/varian, carousel, animasi, bahasa, unggahan, preview; updater bila ada di staging |
| `po` | Khusus push/PR staging: checkout, kuota/habis, Midtrans/Fonnte **tiruan**, idempotensi dan race; MariaDB 10.5 sementara |
| `routing` | Tes Apache asli yang sudah ada; dijalankan manual pada lingkungan dengan Apache+PHP CGI yang cocok, bukan job Ubuntu fase ini |

`php tools/ci.php all` menjalankan lint/PHP/JavaScript; **tidak** menjalankan PO atau Apache. Mode PO sengaja eksplisit dan menolak DSN nonlokal. Pengujian membuat akun/konten uji pada direktori sementara; bukan akun/konten hosting. Tes PO membuat dan menghapus database acak pada layanan uji. Password MariaDB yang tertulis dalam YAML adalah password dummy untuk container sekali pakai, bukan rahasia bisnis.

Tes SEO baru yang belum ada pada garis kode staging lama dilaporkan `SKIP (not available on this branch)` satu per satu; tes inti wajib tetap harus ada dan lulus. File `*-cases.php` adalah bagian dari suite induk, tidak dijalankan sendiri. Tes PO manual/demo lama yang telah diganti Midtrans tidak dijadikan tes flow aktif.

## Yang tetap manual

- Push pertama dan aktivasi/rules GitHub memerlukan akses pemilik repository.
- Review tampilan browser/Safari, perangkat nyata, kualitas foto, aksesibilitas visual dan performa lapangan.
- Audit hosting/Google/SEO live. CI tidak merayapi produksi setiap push.
- Backup dan deployment SSH; isi CMS hosting, gambar unggahan, akun, metadata keamanan dan pesanan tidak dibawa ke runner.
- Tes Apache asli dan smoke test Hostinger/LiteSpeed setelah rilis. Tes HTTP PHP builtin bukan pengganti validasi `.htaccess`.

## Catatan verifikasi implementasi

Runner diuji lokal pada macOS/PHP 8.5/Node 24; GitHub direncanakan memakai Linux/PHP 8.3. YAML dan ekspresi workflow diperiksa dengan actionlint. Pada setup awal hasil GitHub belum tersedia. Kini run main dan staging sudah diverifikasi; lihat [status aktivasi](STATUS.md). Docker daemon lokal belum berjalan, sehingga service container MariaDB GitHub belum diuji melalui Docker lokal.

Fixture `tests/admin-ui.php` diperbarui: menyalin modul admin yang sekarang dibutuhkan dan menghitung tiga slot foto produk tanpa menghitung slot foto varian sebagai slot utama/detail. Perubahan ini hanya tes; tidak mengubah login, role, halaman admin, atau data aplikasi.

## Hasil verifikasi lokal — 2 Desember 2026

| Checkout | Hasil |
|---|---|
| Main | Lint 90 perintah, 18 suite PHP, 12 suite JavaScript lulus |
| Staging | Lint 114 perintah, 15 suite PHP, 13 suite JavaScript lulus; tiga suite SEO baru belum ada dan dilaporkan eksplisit |
| PO staging | 70 assertion pada satu suite Midtrans aktif lulus dengan transport palsu, instance MySQL 9.4 lokal sementara dimatikan setelah tes |
| Workflow | actionlint 1.7.7 lulus; YAML dan enam skenario status gate (sukses/gagal/skipped/cancelled) lulus |
| Runner | Argumen tak dikenal dan PO tanpa DSN lokal menghasilkan exit nonnol |

Jumlah lint menghitung perintah pemeriksaan, bukan assertion. Pemeriksaan JSON juga berjalan. Tes sintaks actionlint hanya alat validasi lokal sementara, bukan dependency website atau langkah build baru. MariaDB 10.5/PHP 8.3 pada runner Linux kemudian lulus di GitHub; bukti run tercatat pada [status aktivasi](STATUS.md).

## Rujukan resmi

- [Sintaks workflow GitHub Actions](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax).
- [Pengamanan workflow dan token minimal](https://docs.github.com/en/actions/reference/security/secure-use).
- [Protected branches dan ketersediaan paket](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches).
- [Service container untuk database uji](https://docs.github.com/en/actions/tutorials/use-containerized-services/use-docker-service-containers).
- [Setup PHP](https://github.com/shivammathur/setup-php).
