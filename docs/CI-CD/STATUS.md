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

Buat branch fitur dari branch tujuan, push branch fitur, buka PR, tunggu CI hijau, lalu merge. Baca [panduan harian](PANDUAN-HARIAN.md). Jangan menggabungkan PO staging ke main. Deployment hosting tetap manual dan perlu backup; tidak ada SSH key/Secrets hosting yang ditambahkan.

Pull Request pembaruan action dari Dependabot tetap perlu ditinjau; tidak di-merge otomatis sebagai bagian setup ini.

## CD hPanel

Workflow dan deployer tersedia; lihat [DEPLOY-HPANEL.md](DEPLOY-HPANEL.md). Koneksi host dikenali, tetapi SSH tanpa password belum diotorisasi. Key khusus sudah dibuat lokal di luar repo. Pengiriman private key ke GitHub Secrets menunggu persetujuan eksplisit; belum ada secrets hosting yang diunggah dan staging otomatis belum diaktifkan.
