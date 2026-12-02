# Membaca kegagalan CI

| Gejala | Yang diperiksa |
|---|---|
| Workflow tidak muncul | YAML sudah dipush ke branch yang benar? Actions diizinkan? Workflow manual tersedia dari default branch? |
| Status menunggu terus | Nama required status benar-benar `CI passed`? Run pertama pernah muncul? Fork menunggu persetujuan? |
| Action tidak diizinkan | Policy Actions perlu mengizinkan dua action resmi GitHub dan setup-php komunitas yang dipin SHA |
| Setup runtime gagal | Buka log setup; cek jaringan registry/runner, SHA, versi PHP/Node. Jangan mematikan tes agar hijau |
| Syntax and JSON merah | Baca nama berkas dan baris parser; koma JSON, kutip atau sintaks PHP/JS mungkin tidak valid |
| PHP regression merah | Buka grup tes yang gagal dan error pertama, bukan hanya kesimpulan akhir |
| `Missing PHP extension` | Cocokkan `php -m` dan daftar ekstensi workflow; WebP juga perlu didukung GD |
| PHP builtin server gagal | Proses lokal diblokir/port fixture gagal; cek log tes. Jangan mengganti target ke server live |
| Foto hilang di fixture | Pastikan aset yang dibutuhkan tes dilacak Git; data CMS produksi bukan data uji repository |
| MariaDB tidak sehat | Buka log service container; cek image, healthcheck, port dan password dummy yang sama |
| PO skipped pada main | Normal: job PO memang khusus staging |
| PO gagal di staging | Pastikan suite aktif `tests/po-midtrans.php` ada; DSN memakai database lokal sementara, bukan kredensial hosting |
| Tes Apache gagal lokal | Modul/binary berbeda per OS; kelompok ini tidak termasuk job Ubuntu fase awal |
| Lokal lulus, GitHub gagal | Bandingkan PHP 8.3/Linux dengan versi lokal, case-sensitive path, GD, izin file, dan proses lokal |

## Cakupan dan batas

- Hijau berarti pemeriksaan yang terdaftar lulus, bukan bukti bebas seluruh bug/security issue atau jaminan ranking Google.
- Tes browser pada Safari/perangkat nyata, kualitas foto dan Lighthouse/CrUX belum diotomatiskan.
- `.htaccess` tidak dieksekusi oleh PHP builtin server; tes rewrite Apache dan smoke test LiteSpeed tetap diperlukan.
- Workflow main dan staging bisa memuat tes berbeda karena fitur/data keduanya berbeda. Daftar tes inti tetap eksplisit; helper `*-cases.php` dijalankan melalui induknya.
- Runner tidak mengunggah backup, akun, kredensial, atau isi data privat sebagai artifact. Log tes menggunakan data fixture; jangan mengganti fixture dengan salinan akun/pesanan nyata.
- Cancel run lama karena concurrency normal ketika ada push baru pada PR yang sama. Run terbaru yang harus lulus.
- Job `CI passed` tetap memeriksa hasil job relevan; kegagalan PO staging tidak ditutupi oleh job PHP yang berhasil.

## Fixture admin lama

Pada setup awal ditemukan fixture `tests/admin-ui.php` hanya menyalin sebagian modul admin, sehingga halaman login fixture gagal. Fixture diperbarui dengan modul PHP admin yang tersedia di branch itu. Pemeriksaan foto juga dibatasi ke `foto`, `detail1`, `detail2` agar slot foto varian tambahan tidak dianggap pelanggaran batas tiga foto produk. Tidak ada assertion autentikasi/CSRF/role yang dihapus dan tidak mengubah kode aplikasi.

## Bila perlu membatalkan CI

Revert commit infrastruktur CI yang terkait melalui PR. Jangan reset hard branch produksi atau memulihkan data CMS/akun lama. Jika required status membuat rollback CI tertahan, pemilik perlu menyesuaikan aturan repository secara sadar; jangan meninggalkan aturan wajib menunjuk workflow yang sudah dihapus.
