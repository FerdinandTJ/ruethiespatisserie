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

## CD hPanel

Workflow dan deployer tersedia; lihat [DEPLOY-HPANEL.md](DEPLOY-HPANEL.md). Koneksi host dikenali, tetapi public key deployment belum dipasang pada authorized_keys hosting. Dengan persetujuan pemilik, dua key khusus yang berbeda sudah disimpan terenkripsi pada GitHub Environment Secrets production/staging, masing-masing bersama host, port, user dan known_hosts yang dipin. Private key tidak masuk repository. AUTODEPLOY_STAGING=false sampai pemasangan public key dan uji staging berhasil. Belum ada deployment ke hosting dari workflow.

PR [#4](https://github.com/FerdinandTJ/ruethiespatisserie/pull/4) dan [#5](https://github.com/FerdinandTJ/ruethiespatisserie/pull/5) lulus CI sebelum digabungkan. Regresi lokal main: 125 pemeriksaan tanpa kegagalan; fixture deployment memeriksa preservasi CMS, foto yang dihapus, Basic Auth, akun privat dan rollback kode.

Hosting mengonfirmasi proc_open CLI dinonaktifkan. Deployer kini memakai Bash dan helper PHP filesystem sehingga disableFunctions tetap dipertahankan; public key perlu memakai forced command Bash.
