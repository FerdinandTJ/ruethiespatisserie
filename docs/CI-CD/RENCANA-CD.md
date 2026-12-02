# Tahap berikutnya: deployment otomatis

**Implementasi tersedia.** Lihat [DEPLOY-HPANEL.md](DEPLOY-HPANEL.md). Dokumen di bawah adalah rancangan awal; pemasangan key server dan smoke test tetap diperlukan sebelum aktivasi otomatis.

## Tahap 2 — staging dahulu

Sebelum memberi akses server, siapkan:

- SSH key khusus deployment dengan akses sekecil mungkin; jangan pakai private key pribadi sehari-hari.
- Host/port/user/path staging yang diverifikasi dan SSH host key yang dipin; jangan menonaktifkan pemeriksaan host key.
- GitHub Environment staging dan Secrets yang terpisah dari produksi.
- Backup kode, JSON CMS, gambar dan data privat di luar webroot sebelum deploy.
- Deploy commit yang sudah lulus CI, bukan sekadar branch terbaru yang bisa berubah di tengah proses.
- Kunci deployment agar dua run tidak menulis checkout bersamaan.
- Updater yang menjaga `menu.json`, kategori, FAQ, galeri, artikel privat, unggahan, password protection dan konfigurasi hosting; jangan rsync `--delete` seluruh folder.
- Upgrade aditif/idempoten hanya bila rilis memang memerlukannya; tes HTTP/admin/PO sandbox setelah deploy.
- Pemulihan kode tanpa mengembalikan akun/auth_version/pesanan/pembayaran lama.

## Tahap 3 — main setelah staging stabil

Mulai dengan tombol manual dan, bila tersedia sesuai paket/repository, persetujuan pada Environment produksi. Pisahkan Secrets dan tujuan deployment dari staging. Tidak ada kredensial hosting yang disediakan ke Pull Request atau proses pengujian kode PR.

Sukses CI, sukses deploy, dan sukses smoke test adalah tiga hasil berbeda. Deployment harus berhenti jika backup, pull, upgrade atau smoke test gagal. Notifikasi kegagalan dapat ditambahkan setelah alur dasarnya terbukti.

Perancangan CD dibuat setelah pemilik memahami run CI dan metode backup/updater hosting sudah diuji. Perubahan keamanan server, token, pembayaran dan isi CMS tidak diperlukan untuk memulai CI.
