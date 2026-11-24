# TODO — Frontend Dashboard Layout

## Tujuan

Mengubah tampilan `frontend` agar menggunakan gaya dashboard/AdminLTE yang konsisten dengan `backend`, dengan menu sementara hanya:

- **Dashboard** → `/site/index`
- **Login** → `/user/sign-in/login`

Dokumen ini hanya menjadi daftar pekerjaan. Implementasi sebaiknya dilakukan bertahap dan setiap item ditandai setelah selesai serta terverifikasi.

## Keputusan desain

- [x] Gunakan tampilan/dashboard AdminLTE backend sebagai referensi visual.
- [x] Frontend dan backend wajib memiliki implementasi layout masing-masing, termasuk view, navigasi, widget presentasi, asset bundle aplikasi, CSS, dan JavaScript.
- [x] Keduanya hanya berbagi library template UI (saat ini `common\assets\AdminLte` beserta dependency UI yang diperlukan), bukan implementasi layout aplikasi.
- [x] Frontend tidak boleh mengimpor layout, widget presentasi, asset bundle, CSS, atau JavaScript milik backend, dan sebaliknya.
- [x] Layout frontend lama tidak digunakan dan boleh dirombak, diganti, atau dihapus setelah memeriksa referensi yang masih aktif. Kompatibilitas visual dengan starter-kit lama tidak diperlukan.
- [x] Pergantian template di masa depan harus terisolasi pada library UI, asset bundle, dan lapisan presentasi masing-masing aplikasi; controller, model, dan logika bisnis tidak boleh bergantung pada template. Pergantian library dapat tetap memerlukan penyesuaian markup, class CSS, atau behavior JavaScript.
- [x] Tidak membuat abstraksi template atau shared layout tambahan saat ini (KISS dan YAGNI).
- [x] Jangan menyalin `backend/views/layouts/common.php` secara langsung karena layout tersebut bergantung pada user backend yang sudah login, timeline, system log, profile, dan control sidebar.
- [x] Pertahankan struktur aplikasi frontend dan buat shell dashboard yang guest-safe.
- [x] Batasi navigasi utama frontend menjadi Dashboard dan Login untuk tahap awal.
- [x] Audit aset gambar backend/frontend yang relevan.
- [x] Tidak ada aset gambar yang perlu dipindahkan saat ini: `anonymous.png`, `yii2-starter-kit.gif`, dan `favicon.ico` sudah tersedia di frontend dengan konten yang sama seperti backend.

## Pekerjaan implementasi

### 1. Asset frontend

- [x] Ubah `frontend/assets/FrontendAsset.php` agar menggunakan dependency AdminLTE yang sama dengan backend (`common\assets\AdminLte`).
- [x] Pertahankan dependency Yii/Bootstrap yang memang masih dibutuhkan oleh form dan widget frontend.
- [x] Hindari dependency CSS/JS ganda yang dapat menyebabkan konflik Bootstrap/AdminLTE.
- [x] Pastikan bundle frontend tetap mengambil `frontend/web/bundle/style.css` dan `frontend/web/bundle/app.js`.
- [x] Jalankan build asset setelah perubahan dengan `npm run build`.
- [x] Verifikasi aturan `.gitignore` untuk `frontend/web/bundle/` dan `frontend/web/assets/`.
- [ ] Verifikasi asset publishing pada runtime Yii2: buka halaman frontend sebagai guest dan pastikan AdminLTE serta bundle frontend dimuat tanpa HTTP 404 atau error JavaScript.
- [x] Verifikasi working tree lokal setelah build (`git status --short`) untuk memastikan output generated tidak ikut di-stage.

**Catatan verifikasi:** `FrontendAsset.php` pada `dev` (`c125fe5c964b8297f9e9fc52ffca0d4de35f6f50`) menggunakan `YiiAsset`, `AdminLte`, dan `Html5shiv`; Bootstrap/Font Awesome tersedia melalui dependency AdminLTE. Pemeriksaan duplikasi bersifat statis, belum diverifikasi di browser. Build `npm run build` berhasil berdasarkan log pengguna (frontend 1 warning, backend 5 warnings, tanpa compilation error). Warning mode Webpack, LESS mixin backend, dan ukuran/performa aset backend di luar cakupan tahap ini. Frontend dapat dirender dan pengguna melaporkan tidak ada error JavaScript baru; status HTTP masing-masing aset AdminLTE belum dikonfirmasi. Verifikasi tersebut dilanjutkan bersama pengujian dashboard. Working tree dilaporkan bersih setelah build. Build tidak dieksekusi ulang oleh agen.

### 2. Base layout frontend

- [x] Rombak atau ganti `frontend/views/layouts/_clear.php`, `base.php`, `main.php`, dan `full-width.php` sesuai kebutuhan AdminLTE; tidak perlu mempertahankan struktur atau tampilan lama.
- [ ] Audit referensi layout pada controller, module, view, dan konfigurasi frontend sebelum menghapus file layout lama; arahkan referensi yang masih aktif ke layout frontend yang sesuai.
- [x] Siapkan class `sidebar-mini` pada `_clear.php` tanpa key-storage backend; class flex lama telah dihapus ketika shell dashboard diterapkan.
- [x] Pertahankan CSRF meta tag, `beginPage()`, `head()`, `beginBody()`, dan lifecycle Yii view pada `_clear.php`.
- [x] Deklarasikan favicon melalui `@web/favicon.ico` di `<head>`; pengguna mengonfirmasi error favicon hilang.
- [x] Verifikasi `_clear.php` yang di-push pengguna pada `dev` (`79ea8ffcabf397aac47dfcd96d2b6a601cdb3732`); frontend berhasil dirender tanpa error baru yang dilaporkan.
- [x] Pastikan layout tetap aman untuk guest dan tidak mengakses `Yii::$app->user->identity` tanpa pengecekan.

### 3. Dashboard shell

- [x] Refactor `frontend/views/layouts/base.php` menjadi shell dashboard dengan struktur utama AdminLTE:
  - navbar/header,
  - sidebar,
  - brand/app name,
  - content wrapper,
  - footer bila masih diperlukan.
- [x] Buat sidebar sederhana dan tidak membawa fitur backend seperti timeline, system log, user management, settings, atau control sidebar.
- [x] Menu sidebar memiliki dua slot: **Dashboard** dan **Login** untuk guest; **Logout** menggantikan Login untuk user terautentikasi (POST).
- [x] Dashboard mengarah ke `/site/index`.
- [x] Login mengarah ke `/user/sign-in/login`.
- [x] Tandai menu Dashboard aktif saat berada di halaman dashboard.
- [x] Tandai menu Login aktif saat berada di halaman login.
- [ ] Pastikan sidebar toggle bekerja pada desktop dan mobile.
- [x] Gunakan icon Font Awesome/AdminLTE yang sudah tersedia; jangan menambah library icon baru.

**Catatan:** shell dashboard dan body class diterapkan dalam commit `94e330e72b451278b46125fa8a5e923bc8840da4`. Checklist implementasi ditandai berdasarkan review statis. Pengujian runtime, toggle sidebar, dan autentikasi belum dijalankan oleh agen karena tidak tersedia checkout/runtime lokal. Layout `main.php` dan `full-width.php` tetap dipertahankan untuk tahap 4.

### 4. Main/content layout

- [x] Sesuaikan `frontend/views/layouts/main.php` agar konten tampil di area `content-wrapper` AdminLTE.
- [x] Pertahankan flash alert.
- [x] Pertahankan breadcrumbs bila masih bermanfaat, tetapi sesuaikan markup/class dengan dashboard.
- [x] Hapus contoh penempatan iklan `DbText('ads-example')` dari layout utama jika tidak lagi menjadi bagian kebutuhan frontend.
- [ ] Pastikan halaman error dan halaman lain yang memakai layout utama tetap dapat dirender.

- [x] Sesuaikan `full-width.php` dan gunakan partial `_content-messages.php` khusus frontend untuk menghindari duplikasi breadcrumbs dan flash alert.

**Catatan:** implementasi tahap 4 pada commit `0a6ce0d12cfbaa2efeba32bb33f42517d6f5e118`. Nama layout lama dipertahankan; tidak ada penghapusan file layout. Audit menyeluruh referensi view belum selesai karena batas panggilan konektor. Review statis dilakukan, tetapi PHP lint dan pengujian runtime belum dijalankan karena checkout/runtime lokal tidak tersedia. Verifikasi render halaman error dan halaman lainnya tetap terbuka.

### 5. Halaman Dashboard

- [x] Ganti isi starter-kit pada `frontend/views/site/index.php` dengan dashboard awal yang bersih.
- [x] Hapus carousel demo (sumber request HTTP 404 `yii2-starter-kit.gif` pada halaman utama telah dihapus; konfirmasi runtime masih diperlukan), jumbotron “Congratulations!”, lorem ipsum, dan link dokumentasi Yii bawaan.
- [x] Tampilkan judul/heading Dashboard yang sesuai dengan aplikasi.
- [x] Gunakan card/content block AdminLTE sederhana sebagai placeholder konten dashboard.
- [x] Jangan menambahkan statistik atau data bisnis palsu sebelum sumber datanya tersedia.

**Catatan:** implementasi pada commit `0c0841dd5127bdb03fd7de1b677bd55d44dc2e9c`. Dashboard menggunakan heading dan card AdminLTE tanpa statistik dummy, query database, atau perubahan controller. Pemeriksaan statis memastikan referensi carousel dan konten demo tidak lagi ada di view index. PHP lint dan pengujian runtime belum dijalankan oleh agen karena checkout/runtime lokal tidak tersedia. Konfirmasi hilangnya 404 gambar tetap menjadi bagian pengujian akhir. File gambar tidak dipindahkan atau dihapus; audit aset fisik dilakukan pada tahap 8.

### 6. Halaman Login

- [ ] Verifikasi `frontend/modules/user/views/sign-in/login.php` tampil konsisten di dalam dashboard shell.
- [x] Sesuaikan card, spacing, heading, dan tombol agar mengikuti AdminLTE tanpa mengubah proses autentikasi.
- [x] Pertahankan error summary, identity, password, remember-me, forgot-password, OAuth, resend activation, dan signup behavior kecuali ada instruksi terpisah untuk menghapusnya.
- [x] Pastikan halaman login tidak mengakses identity user yang belum tersedia (review statis).
- [x] Pertahankan behavior/controller redirect setelah login tanpa perubahan source code autentikasi.
- [ ] Verifikasi redirect, validasi login, dan tampilan form pada runtime.

**Catatan:** implementasi tahap 6 pada commit `3c15468ee95a7401faf6671748167b550d3d52be`. Login menggunakan card AdminLTE responsif, autocomplete username/current-password, dan ActiveForm yang sama; OAuth dan tautan pendukung berada di luar form. Semua field, route pendukung, kondisi aktivasi, dan widget OAuth dipertahankan berdasarkan review statis. Tidak ada perubahan controller, model, dependency, atau aset gambar. PHP lint dan pengujian runtime belum dijalankan karena checkout/runtime lokal tidak tersedia; checklist visual dan autentikasi runtime tetap terbuka.

**Laporan runtime pengguna:** login dan logout berhasil, tetapi dua perilaku berikut belum sesuai kebutuhan. Perbaikan source code diterapkan setelah tahap 7 pada commit `2f8d246abffaa61409d8bfb5cbc4eba97fcca125`; verifikasi runtime masih diperlukan.

- [x] Arahkan pengguna ke Dashboard (`/site/index`) setelah login berhasil melalui `SignInController::actionLogin()`; ganti `goBack()` dengan `redirect(['/site/index'])`.
- [x] Tambahkan konfirmasi sebelum logout pada menu frontend dengan mekanisme bawaan Yii (`data-confirm`), tetap menggunakan POST.
- [x] Verifikasi popup konfirmasi logout muncul (dikonfirmasi pengguna).
- [ ] Verifikasi bahwa Cancel tidak mengakhiri sesi.
- [x] Arahkan logout berhasil ke Dashboard melalui `redirect(['/site/index'])` pada `SignInController::actionLogout()`; commit `9e3c916f081781d279cbf6ad92cd512183d80f7e`.
- [x] Sederhanakan redirect login/logout dengan mengembalikan `goHome()` dan menghapus override `homeUrl` pada `frontend/config/web.php`. Yii2 menentukan homepage dari base URL request; `defaultRoute` tetap `site/index`. Pretty URL sudah aktif, sehingga `_urlManager.php` dan `.htaccess` tidak perlu diubah. Alias `@frontendUrl` dan konfigurasi lintas aplikasi tetap dipertahankan. Commit `da86a72c94492e6549dbccb538f73d7939648f9d` menggantikan implementasi redirect eksplisit sebelumnya.
- [x] Periksa nilai URL `.env` aktual: frontend `http://demographic.localhost/yii2-demographic`, backend dan storage menggunakan prefix `/backend` dan `/storage` di bawah base URL yang sama.
- [x] Identifikasi penyebab ketidaksesuaian base URL: host `demographic.localhost` sebelumnya tidak memiliki VirtualHost khusus; request Yii terdeteksi dengan prefix `/yii2-demographic/frontend/web`.
- [x] Verifikasi perbaikan Apache VirtualHost dengan Alias ke masing-masing web root. Pengguna melaporkan `Syntax OK`, Apache aktif setelah restart, dan hasil diagnostik frontend sesuai: `requestBaseUrl=/yii2-demographic`, `requestScriptUrl=/yii2-demographic/index.php`, `urlManagerBaseUrl=/yii2-demographic`, `homeUrl=/yii2-demographic/`, `dashboardUrl=/yii2-demographic/site/index`.
- [x] Pertahankan `goHome()`, Pretty URL, dan deteksi otomatis base URL; tidak perlu override `request.baseUrl`.
- [x] Dokumentasikan contoh deployment Apache pada [docs/installation_project.md](../docs/installation_project.md#apache-on-linux-demographic-single-domain-development-setup); panduan dipindahkan dari dokumentasi starter-kit ke dokumentasi khusus proyek.
- [ ] Hapus dua VirtualHost demographic lama setelah memastikan tidak digunakan; jangan mengubah proyek news. Pada laporan terakhir keduanya masih aktif.
- [ ] Verifikasi backend dan file storage melalui URL prefix baru.
- [ ] Hapus kode diagnostik sementara pada checkout lokal, jangan commit.
- [ ] Verifikasi ulang redirect login/logout pada runtime setelah perbaikan Apache.
- [ ] Audit DocumentRoot VirtualHost default yang masih mengarah ke direktori induk repository; tangani terpisah tanpa merusak proyek lain.
- [ ] Verifikasi ulang login, redirect, konfirmasi logout, dan logout setelah kedua perbaikan tersebut.

### 7. CSS dan JavaScript

- [x] Refactor `frontend/web/css/style.less` dari gaya starter-kit lama menuju penyesuaian kecil untuk AdminLTE.
- [x] Hapus aturan lama yang tidak lagi relevan seperti `.wrap`, jumbotron starter-kit, dan Glyphicons sorting bila sudah digantikan oleh Font Awesome/AdminLTE.
- [x] Audit `frontend/web/css/_article.less` dan import-nya: view artikel bawaan menggunakan card dan utility Bootstrap; selector lama tidak ditemukan dalam view artikel yang diperiksa. Import dilepas dari `style.less`; file fisik dipertahankan sampai audit penggunaan lintas view dan konten dinamis selesai; belum ada bukti cukup untuk menghapus file fisik.
- [x] Tambahkan CSS khusus hanya jika AdminLTE tidak sudah menyediakan utility/component yang dibutuhkan.
- [x] Gunakan `frontend/web/js/app.js` hanya untuk behavior frontend spesifik; jangan menduplikasi behavior bawaan AdminLTE.

- [ ] Jalankan ulang `npm run build` setelah perubahan LESS dan pastikan output frontend berhasil dikompilasi.
- [ ] Verifikasi styling dashboard, login, dan artikel pada runtime jika ada laporan regresi.

**Catatan:** tahap 7 menghapus styling body/layout, footer, jumbotron, dan Glyphicons lama. Indikator sorting GridView menggunakan font Font Awesome yang telah tersedia; styling hint, error summary, dan grid yang umum tetap dipertahankan. `app.js` hanya berisi komentar dan tidak diubah; tidak ada duplikasi behavior AdminLTE. Route artikel, controller, dan test artikel tetap dipertahankan. Review statis dilakukan; build Webpack dan pengujian runtime belum dijalankan karena environment lokal tidak tersedia. Commit CSS: `5ee1ab2ef757fb54c5ccaa3df30581acb4737bd8`, koreksi escape CSS: `935a952a279ef98940b345818c29c8dcbbd176b3`. Dua temuan autentikasi tahap 6 diperbaiki pada commit berikutnya; runtime belum diverifikasi.

### 8. Aset gambar

- [x] Bandingkan `backend/web/img/anonymous.png` dengan `frontend/web/img/anonymous.png`: sudah sama, tidak perlu dipindahkan.
- [x] Bandingkan `backend/web/img/yii2-starter-kit.gif` dengan `frontend/web/img/yii2-starter-kit.gif`: sudah sama, tidak perlu dipindahkan.
- [x] Bandingkan favicon backend/frontend: sudah sama, tidak perlu dipindahkan.
- [ ] Jika nanti brand dashboard menggunakan logo baru dari backend atau sumber lain, salin aset tersebut ke `frontend/web/img/` dan referensikan melalui asset/url frontend; jangan membuat frontend bergantung langsung pada path `backend/web`.
- [x] Audit referensi aset demo sebelum penghapusan: GIF masih direferensikan oleh migration seed `common/migrations/db/m150725_192740_seed_data.php` dan fixture `tests/common/fixtures/data/widget_carousel_item.php`; pertahankan file fisik agar referensi tetap valid.
- [x] Tidak memindahkan, menyalin, atau menghapus gambar pada tahap ini; tidak ada logo baru yang dibutuhkan.

**Catatan tahap 8:** Git blob SHA ketiga pasang aset frontend/backend identik: `anonymous.png` (16608 byte), `yii2-starter-kit.gif` (3643 byte), `favicon.ico` (318 byte). Favicon tetap direferensikan dari `_clear.php` melalui `@web/favicon.ico`. GIF tidak lagi dimuat oleh dashboard, tetapi masih diperlukan untuk menjaga referensi seed dan fixture. Avatar dipertahankan secara konservatif; audit seluruh referensi dinamis belum dilakukan. Tidak ada perubahan migration, fixture, database, backend, atau file gambar. Checklist logo baru hanya berlaku bila kebutuhan tersebut muncul. Pengujian runtime dan build tetap belum dijalankan oleh agen.

## Pengujian dan verifikasi

- [ ] Jalankan `npm run build`.
- [ ] Jalankan test frontend yang relevan terlebih dahulu.
- [x] Verifikasi halaman dashboard sebagai guest (screenshot pengguna setelah perbaikan Apache; route default `site/index` melalui URL root frontend).
- [ ] Verifikasi `/user/sign-in/login` sebagai guest.
- [ ] Verifikasi submit login valid dan invalid.
- [ ] Verifikasi responsive sidebar/navbar pada viewport mobile.
- [ ] Verifikasi tidak ada error JavaScript di browser console.
- [ ] Verifikasi tidak ada asset 404.
- [ ] Verifikasi halaman error tetap dapat ditampilkan.
- [ ] Verifikasi route frontend lain tidak rusak meskipun tidak ditampilkan di menu.
- [ ] Review diff dan pastikan tidak ada perubahan backend atau file yang tidak terkait.
- [ ] Audit import, alias path, asset dependency, dan referensi view untuk memastikan tidak ada coupling presentasi frontend ke backend atau sebaliknya.
- [ ] Review perubahan controller: hanya redirect login/logout dan konfigurasi homepage frontend yang sengaja diubah sesuai permintaan pengguna; validasi dan autentikasi tetap dipertahankan. Pastikan tidak ada perubahan model atau logika bisnis terkait template.

## Acceptance criteria

- [ ] Frontend secara visual menggunakan dashboard/AdminLTE yang selaras dengan backend.
- [ ] Layout frontend dan backend terpisah; hanya library template UI dan dependency UI umum yang digunakan bersama.
- [ ] Tidak ada shared layout, widget presentasi lintas aplikasi, atau referensi langsung ke asset bundle/CSS/JS aplikasi lain.
- [ ] Layout frontend lama dan styling demo yang tidak digunakan telah dibersihkan setelah audit referensi.
- [ ] Detail template UI tidak bocor ke controller, model, atau logika bisnis; penggantian template dapat dibatasi pada library UI dan lapisan presentasi.
- [ ] Navigasi utama yang terlihat hanya Dashboard dan Login.
- [ ] Dashboard dan Login dapat dibuka oleh guest tanpa exception.
- [ ] Login tetap berfungsi seperti sebelum perubahan.
- [ ] Tidak ada query timeline/system log atau ketergantungan user backend pada layout frontend.
- [ ] Tidak ada duplikasi library UI yang menyebabkan konflik.
- [ ] Asset build berhasil dan halaman tidak menghasilkan 404 CSS/JS/image.
- [ ] Tampilan usable pada desktop dan mobile.

## Rekomendasi

- [x] **Rekomendasi diterapkan:** jadikan item kedua sebagai slot autentikasi adaptif: tampil **Login** untuk guest dan **Logout** untuk user yang sudah login. Ini menjaga menu tetap dua item sambil menghindari kondisi user login tanpa akses logout.
- [ ] **Rekomendasi:** jangan memindahkan atau menduplikasi gambar hanya untuk menyamakan dashboard bila file yang sama sudah ada di `frontend/web/img`.
