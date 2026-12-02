# Deployment Hostinger

## Alur

- PR dan CI tetap wajib. Main dan staging tidak saling membawa fitur.
- **Main:** Actions → Deploy hPanel → Run workflow → branch workflow **main**, target **main**. Hanya commit terbaru main yang telah lulus CI push dapat dikirim.
- **Staging:** otomatis sesudah CI push staging berhasil, setelah repository variable `AUTODEPLOY_STAGING=true` diaktifkan. Sebelum itu gunakan tombol manual dengan branch workflow **main**, target **staging**.
- Jangan mengedit konten admin selama deployment. Deployment berhenti bila ada perubahan kode hosting di luar file CMS yang diizinkan.
- Rilis yang memerlukan CLI upgrade tetap harus ditinjau dan dijalankan secara terencana; workflow tidak menjalankan migrasi atau perintah pembayaran secara otomatis.

## Satu kali: akses hosting

Host `145.223.108.90`, port `65002`, user `u857797475`.

Entry point dipasang **di luar webroot**:
`/home/u857797475/domains/ruethiespatisserie.com/ruethies-deploy/deploy.sh`.

Gunakan dua key khusus, masing-masing untuk main dan staging. Private key hanya berada pada Environment Secrets GitHub dan salinan aman lokal; jangan masukkan ke repo, chat, File Manager publik, atau log.

Di GitHub Settings → Environments, buat `production` dan `staging`, dengan secret berikut di **masing-masing environment**:

| Secret | Isi |
|---|---|
| `HPANEL_HOST` | `145.223.108.90` |
| `HPANEL_PORT` | `65002` |
| `HPANEL_USER` | `u857797475` |
| `HPANEL_SSH_KEY` | Private key deployment khusus environment tersebut |
| `HPANEL_KNOWN_HOSTS` | Entri host key yang sudah diverifikasi untuk `[145.223.108.90]:65002` |

Host key awal diambil dari catatan `known_hosts` komputer yang sebelumnya sudah dipercaya; bukan menerima key baru tanpa pemeriksaan. Jika Hostinger mengganti host key, verifikasi dahulu melalui SSH/hPanel sebelum memperbarui secret.

Di SSH hPanel, pasang script dari commit main yang sudah ditinjau dan gabungkan public key ke `~/.ssh/authorized_keys`. Jangan menimpa key lain. Format key:

```text
restrict,command="/bin/bash /home/u857797475/domains/ruethiespatisserie.com/ruethies-deploy/deploy.sh main" ssh-ed25519 PUBLIC_KEY_MAIN
restrict,command="/bin/bash /home/u857797475/domains/ruethiespatisserie.com/ruethies-deploy/deploy.sh staging" ssh-ed25519 PUBLIC_KEY_STAGING
```

`restrict` mematikan PTY, forwarding dan fitur SSH tambahan. Forced command hanya menerima `deploy <branch> <40-digit-SHA>` untuk branch yang ditugaskan. Key GitHub tidak memberi shell interaktif.

Entry point Bash menjalankan `git`, `tar`, `curl` dan `flock` secara langsung. Helper `ruethies-deploy/deploy-files.php` hanya memproses file/JSON, dipasang dari `tools/deploy-hpanel-files.php`. Pastikan PHP CLI serta keempat perintah tersebut tersedia. **Tidak memerlukan proc_open/exec/shell_exec/system/popen/passthru di PHP**; pertahankan disableFunctions hosting. Origin hosting harus tepat `https://github.com/FerdinandTJ/ruethiespatisserie.git`. Checkout main/staging harus pada branch yang sesuai, tidak memiliki perubahan staged, dan dapat fast-forward.

Script server tidak otomatis diganti oleh deploy berikutnya. Jika alat deployment berubah, tinjau diff dan perbarui salinan privat secara eksplisit dari SSH pemilik.

## Pengamanan data

- Satu lock privat untuk seluruh deployment main/staging.
- GitHub memverifikasi CI dari workflow `ci.yml` pada SHA branch terbaru; server memeriksa ulang origin branch dan ancestry.
- Backup publik dan data privat ke `deploy-backups/cd-<branch>-<waktu>-<acak>/` sebelum penulisan. Folder privat 0700.
- JSON hosting, akun, auth_version, artikel, konfigurasi, database PO dan unggahan lama tidak ditimpa. Tidak ada `reset --hard`, `git clean`, atau `rsync --delete`.
- File kode berubah diganti secara atomik per file; **seluruh rilis bukan pertukaran direktori atomik**. Gunakan waktu sepi, hentikan sementara pengeditan admin; request saat pergantian file masih bisa melihat versi campuran singkat. Backup privat adalah salinan berkas, bukan snapshot database.
- Gambar baru dari Git boleh dipasang bila belum pernah dilacak sebelumnya dan belum ada di hosting. Gambar lama tidak ditimpa atau dihidupkan lagi setelah dihapus melalui admin. Pembaruan gambar lama memerlukan peninjauan terpisah.
- Blok password protection hPanel bertanda dipertahankan; konfigurasi auth khusus yang tidak bertanda menghentikan deploy. Staging tanpa password tetap tanpa password; noindex berasal dari aturan proyek.
- Blok FAQ hasil CMS pada index.html/llms.txt dipertahankan; kode template lainnya diperbarui. Respons SSR tetap mengambil FAQ hosting.
- Metadata Git dimajukan dengan `reset --mixed` sesudah penulisan kode; perubahan CMS tetap terlihat sebagai perubahan lokal. Stash hosting lama tidak disentuh.

## Pemeriksaan dan kegagalan

Setelah kode dipasang: lint index.php dan HTTP HTTPS `/`, `/menu/`, `/sitemap.xml` harus 200 dengan isi HTML/XML yang sesuai. Ini smoke test, bukan pengganti pengujian login/OTP/CMS/PO setelah rilis. Basic Auth penuh pada staging membuat smoke test gagal sampai ada pemeriksaan terautentikasi yang dirancang terpisah.

Jika perintah atau smoke test gagal, script mencoba mengembalikan **hanya kode yang disentuh** dan revisi Git sebelumnya. CMS, akun dan pesanan terkini tetap dipertahankan. Exit nonnol membuat GitHub merah. Gangguan proses/server paksa dapat memerlukan pemulihan manual.

Backup `revision.json` mencatat versi sebelum/sesudah dan path yang disentuh. `code/` berisi versi sebelumnya untuk file yang ada; path pada manifest yang tidak ada di code/ adalah file baru. Pemulihan manual melalui SSH pemilik: hentikan deployment, periksa manifest, pulihkan **path kode itu saja**, hapus hanya file baru yang tercantum, lalu `git reset --mixed <before>`. Jangan mengekstrak seluruh public.tar.gz ke produksi atau memulihkan private.tar.gz tanpa audit; itu dapat mengembalikan konten/akun lama. Jangan memulihkan database pesanan dari backup kode.

Backup tidak dihapus otomatis. Evaluasi retensi setelah beberapa deployment stabil.

## Aktivasi

1. Pasang script dan kedua public key dari instruksi setup yang disediakan.
2. Jalankan deploy manual **staging** dan uji situs/admin/PO sandbox.
3. Bila lulus, aktifkan `AUTODEPLOY_STAGING=true` di repository Variables.
4. Jalankan main secara manual setelah waktu rilis dipilih. Main tidak auto-deploy setiap merge.

Rujukan: [workflow_run](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows#workflow_run), [environment dan secrets](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments).

## Perbaikan hosting dengan proc_open nonaktif

Jika installer lama menulis `proc_open CLI tidak tersedia`, website belum dideploy. File dan public key mungkin sudah terpasang sebelum pemeriksaan gagal. Pasang entry point Bash dan helper baru, lalu ubah **hanya dua baris key deployment** pada authorized_keys dari forced command PHP ke `/bin/bash .../deploy.sh main|staging`. Key SSH lain tetap dipertahankan. Private key GitHub Secrets tidak perlu diganti. Jangan mengaktifkan kembali fungsi eksekusi proses PHP untuk mengatasi ini. Tes fixture menjalankan helper dengan seluruh fungsi proses PHP tersebut dinonaktifkan.
