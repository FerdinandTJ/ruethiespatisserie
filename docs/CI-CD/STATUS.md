# Status aktivasi CI — 2 Desember 2026

CI sudah dipush dan dijalankan di GitHub, bukan hanya divalidasi lokal.

| Branch | Run pertama yang diverifikasi | Hasil |
|---|---|---|
| main (`b9acb29`) | [CI main](https://github.com/FerdinandTJ/ruethiespatisserie/actions/runs/46864228491) | Lulus pada Ubuntu/PHP 8.3/Node 24 |
| staging (`0237b5e`) | [CI staging](https://github.com/FerdinandTJ/ruethiespatisserie/actions/runs/46865361006) | Lulus, termasuk MariaDB 10.5 dan PO/provider tiruan |

## Proteksi branch yang aktif

- Main dan staging wajib menerima perubahan lewat Pull Request.
- Status `CI passed` dari aplikasi GitHub Actions harus lulus; branch PR harus terbaru terhadap target sebelum merge.
- Aturan juga berlaku untuk administrator; `git push origin main`/`staging` langsung bukan lagi alur perubahan sehari-hari.
- Force push dan penghapusan branch diblokir.
- Percakapan review harus diselesaikan.
- Tidak mewajibkan approval reviewer lain, agar pemilik tunggal tetap bisa merge PR-nya sendiri setelah CI lulus.

Periksa konfigurasi melalui Settings → Branches pada repository. Aturan adalah pengaturan GitHub, bukan efek otomatis dari file YAML; pemilik dapat meninjau/mengubahnya melalui akses administrator.

## Alur berikutnya

Buat branch fitur dari branch tujuan, push branch fitur, buka PR, tunggu CI hijau, lalu merge. Baca [panduan harian](PANDUAN-HARIAN.md). Jangan menggabungkan PO staging ke main. Deployment hPanel menggunakan workflow tersendiri dan memerlukan backup; status akses terbaru ada pada bagian CD di bawah.

Pull Request pembaruan action dari Dependabot tetap perlu ditinjau; tidak di-merge otomatis sebagai bagian setup ini.

## CD hPanel — aktif 2 Desember 2026

- Environment production/staging memiliki SSH key deployment terpisah dan Secrets terenkripsi. Private key tidak berada di repository.
- Public key dan entrypoint Bash sudah terpasang di direktori privat hosting. disableFunctions PHP tetap dipertahankan; helper tidak memerlukan proc_open atau fungsi eksekusi proses lain.
- [Deployment staging pertama](https://github.com/FerdinandTJ/ruethiespatisserie/actions/runs/46882988279) berhasil lewat GitHub Actions pada commit staging `09e13f6` yang telah lulus CI.
- `AUTODEPLOY_STAGING=true`: setelah merge ke staging dan CI push berhasil, workflow mengirim commit yang sama ke hPanel.
- Main tetap manual: Actions → Deploy hPanel → Run workflow, pilih branch workflow **main**, target **main**. Main belum dideploy melalui workflow pada aktivasi awal ini.
- Smoke test publik staging: `/`, `/menu/`, `/snack-box-cikarang/`, `/pre-order/` dan `/sitemap.xml` merespons 200 dengan noindex. `/admin/` merespons 200 berisi form login (bukan dashboard tanpa autentikasi).
- Isolasi produksi: `/staging/` merespons 403 dan `/%73taging/` merespons 404. Beranda produksi tetap 200.
- Pemeriksaan ini tidak membuat pesanan, tidak mengirim WhatsApp dan tidak menguji pembayaran nyata. Login/OTP serta edit CMS tetap perlu pemeriksaan pemilik setelah rilis aplikasi.

Panduan instalasi, backup, batas deployment dan pemulihan: [DEPLOY-HPANEL.md](DEPLOY-HPANEL.md).
