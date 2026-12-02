# Setup awal di GitHub

## 1. Kirim workflow ke repository

Perubahan lokal belum membuat Actions berjalan. Workflow harus dipush ke branch yang diuji. Pastikan diff hanya berisi perubahan yang memang ingin dikirim; jangan ikutkan akun, token, backup, JSON privat atau perubahan pengguna yang tidak terkait.

Workflow ada pada `.github/workflows/ci.yml`. Push ke **main/staging** atau Pull Request dengan target **main/staging** memicu pemeriksaan. PR memakai `pull_request`, bukan `pull_request_target`, dan tidak memperoleh secrets hosting. PR dari fork mungkin menunggu persetujuan maintainer.

Untuk menerapkan CI yang sama ke staging, bawa **commit CI saja**. Jangan merge seluruh staging ke main karena ada PO. Kedua branch harus memiliki YAML dan `tools/ci.php` agar push di masing-masing branch memakai versi CI itu. PR ke staging menguji gabungan perubahan PR dengan kode staging.

## 2. Izinkan GitHub Actions

Buka repository → **Settings → Actions → General**.

- Pastikan Actions diperbolehkan.
- Jika membatasi action, izinkan `actions/checkout`, `actions/setup-node` dan `shivammathur/setup-php`, termasuk referensi SHA. Setup PHP adalah action komunitas yang dipakai untuk menyiapkan runtime, bukan layanan hosting.
- Gunakan **Read repository contents permission** untuk workflow token. Workflow juga menetapkan `contents: read` dan checkout tidak menyimpan kredensial Git.
- Tidak perlu menambahkan GitHub Secrets untuk fase CI ini.

Nama/lokasi menu dapat berubah; rujuk [dokumentasi GitHub](https://docs.github.com/en/actions/reference/workflows-and-actions/workflow-syntax) bila tampilan berbeda.

## 3. Periksa run pertama

Buka tab **Actions → CI**, pilih commit yang baru dipush.

- `PHP 8.3 and JavaScript`: setup runtime, sintaks/JSON, tes PHP, tes JS.
- `Staging PO sandbox fixtures`: jalan untuk branch staging atau PR ke staging; **skipped pada main adalah normal**.
- `CI passed`: hijau hanya bila semua job yang relevan sukses; gagal/cancelled tidak dianggap lulus.

Klik langkah yang merah, buka grup nama tes dan baca error pertamanya. Summary menampilkan jumlah perintah lulus/gagal serta tes opsional yang belum tersedia pada branch tersebut. Ini bukan jumlah assertion atau skor keamanan.

Bila Actions sudah tersedia di default branch, **Run workflow** bisa dipakai untuk memilih main/staging dan menjalankannya tanpa commit tambahan. Manual run pada branch fitur yang bukan staging tidak menjalankan job PO; gunakan PR ke staging untuk menguji PO.

## 4. Atur perlindungan branch setelah run pertama hijau

Dari **Settings → Rules → Rulesets** atau **Branches → Branch protection**, buat aturan terpisah untuk main dan staging:

1. Targetkan branch yang benar.
2. Aktifkan **Require a pull request before merging**.
3. Aktifkan **Require status checks to pass**, lalu pilih status **`CI passed`** dari run yang sudah muncul. Nama job sengaja stabil.
4. Aktifkan penyelesaian percakapan review jika diperlukan.
5. Larang force push dan penghapusan branch penting.
6. Jika ada kolaborator reviewer, pertimbangkan satu approval. Jika Anda bekerja sendiri, jangan mewajibkan approval orang lain yang belum tersedia: penulis tidak bisa menyetujui PR-nya sendiri.

Jangan mengunci required status yang belum pernah muncul atau salah nama; PR dapat tertahan selamanya. Workflow tidak memakai filter path, sehingga PR dokumentasi pun mendapatkan status tersebut. Opsi ini tergantung visibilitas repository dan paket GitHub. Jika tidak tersedia, pertahankan disiplin PR dan pemeriksaan manual; jangan menganggap file YAML otomatis mengaktifkan proteksi branch.

**File YAML tidak mengaktifkan aturan branch dengan sendirinya.** Pada setup repository ini aturan telah diterapkan dan diverifikasi melalui akses pemilik; lihat [status aktivasi](STATUS.md). Tidak ada token GitHub berhak admin yang disimpan dalam proyek.

## 5. Dependabot dan biaya

Dependabot membuka PR pembaruan action mingguan. Tinjau sumber, perubahan SHA/release dan hasil CI sebelum merge; tidak ada auto-merge. Jangan mengganti pin SHA dengan referensi `main` agar error setup hilang.

Periksa **Settings → Billing / Actions usage** sebelum memperluas matrix. Ketersediaan menit dan biaya berbeda menurut paket/visibilitas repository. Fase awal hanya satu versi PHP dan satu versi Node; concurrency membatalkan run lama untuk PR/branch yang sama agar tidak menumpuk.
