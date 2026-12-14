# Audit Ulang HIPMI — Laporan Bug Hunter

Tanggal: 27 Nov 2026  
Status: **read-only**. Tidak ada file diubah, dibuat, dihapus, di-format, di-commit, atau dijalankan migrasi/test saat audit.

## What this repo does

Aplikasi profil HIPMI PT PalComTech berbasis Laravel 12 + Livewire 4: halaman publik (beranda, informasi, galeri, UMKM, struktur) dan panel admin dengan 11 modul. Data bisnis utama disimpan di SQLite lokal atau MySQL produksi.

Beban yang diasumsikan: satu organisasi, beberapa admin bersamaan — bukan ribuan request/detik. Karena itu, konkurensi yang ditunjukkan di bawah adalah tab/admin yang bertabrakan, bukan beban puncak.

Laporan ini menggabungkan empat pemeriksaan paralel (verifikasi 21 temuan lama, keamanan/akses, integritas data, test/deploy), lalu setiap temuan di-cross-checkAgainst kode saat ini.

---

## Must fix

### 1. Admin bisa menghapus file arbitrari lewat `reviewPhotos`

**Lokasi:** `app/Livewire/Actions/Admin/Submissions.php:30,141-145`, `app/Support/Media.php:46-56`, `app/Support/Rules.php:36-39`

- **Apa ini:** `reviewPhotos` adalah properti publik Livewire, tetapi validasinya hanya `array|max:5`, tanpa aturan untuk tiap elemen.
- **Masalah:** Admin dengan akses `submissions` bisa mengirim update Livewire berisi `["../../../.env"]`, menyimpannya lewat `saveReview`, lalu memicu `delete()`. `Media::delete()` hanya menolak path absolut/`http`, bukan `..`, jadi `.env` ikut terhapus.
- **Perbaikan:** tambah `'reviewPhotos.*' => Rules::relativePath()` pada validasi, dan di `Media::delete()` pastikan `realpath()` masih di dalam root `storage/app/public`.
- **Jika diabaikan:** admin hak terbatas bisa menghapus file apa pun yang writable oleh PHP, termasuk kredensial dan database.

### 2. Admin bisa menghapus file arbitrari lewat `banner` informasi

**Lokasi:** `app/Livewire/Actions/Admin/Info.php:34,58-59,135-145`

- **Apa ini:** Properti `banner` divalidasi hanya sebagai string biasa; penghapusan hanya menolak path yang diawali `http`.
- **Masalah:** Update Livewire dengan `banner="../../../.env"` → `save()` → `delete()` menghapus file di luar storage. Jalur impor sudah aman, tapi jalur Livewire langsung tidak.
- **Perbaikan:** pakai `Rules::relativePath()` untuk `banner` dan validasi path ternormalisasi di `delete()` serta saat menghapus `$oldBanner`.
- **Jika diabaikan:** eskalasi dari “admin media” menjadi penghapusan file server sembarangan.

### 3. View paginasi Audit belum ikut ke git

**Lokasi:** `resources/views/vendor/pagination/hipmi.blade.php`, `resources/views/livewire/admin/audit.blade.php:70`

- **Apa ini:** Blade memanggil `pagination::hipmi`, tetapi file view-nya masih **untracked**.
- **Masalah:** Clone/CI/deploy bersih dari commit tidak punya file itu; buka `/admin/audit` saat log > 1 halaman → `View [pagination::hipmi] not found`. Lokal lolos karena file ada di working tree dan view sudah ter-compile.
- **Perbaikan:** stage file vendor tersebut bersama perubahan blade, atau kembalikan ke `$logs->links()`.
- **Jika diabaikan:** halaman Audit 500 tepat di lingkungan yang paling penting (CI/produksi).

### 4. Approve/reject pengajuan masih race

**Lokasi:** `app/Livewire/Actions/Admin/Submissions.php:40-56,58-77,200-239`, `tests/Feature/ApproveRaceTest.php:24-42`

- **Apa ini:** Cek status ada di `approve()`/`reject()`, sedangkan `publishSubmission()` mengunci baris tetapi tidak mengecek ulang status.
- **Masalah:** Dua approve bersamaan tetap masuk: foto usaha dihapus dan dibuat ulang, `is_active` dipaksa `true`. Approve-vs-reject membuat baris `ditolak` tetapi tetap terhubung ke usaha yang tampil. Test hanya menghitung jumlah `Business`.
- **Perbaikan:** pindahkan guard ke dalam transaksi setelah `lockForUpdate()`, di kedua jalur approve dan reject.
- **Jika diabaikan:** aksi admin saling menimpa tanpa jejak yang jelas.

### 5. Impor cadangan bisa 500 karena duplikat `business_id`

**Lokasi:** `app/Livewire/Actions/Admin/Settings.php:168-182,314-324`, `database/migrations/2026_11_22_000001_add_unique_business_id_to_submissions.php`

- **Apa ini:** Validasi hanya mengecek bahwa `business_id` ada di daftar usaha, bukan bahwa nilainya unik.
- **Masalah:** Dua baris dengan `business_id = 7` lolos validasi, lalu index unik menolak baris kedua sehingga seluruh transaksi rollback dan admin melihat error generik.
- **Perbaikan:** hitung kemunculan `business_id` non-null sebelum transaksi dan beri `addError('backupFile', ...)` yang jelas.
- **Jika diabaikan:** cadangan lama dianggap rusak padahal hanya perlu pesan validasi.

### 6. `previous_status` hilang setelah ekspor/impor

**Lokasi:** `app/Livewire/Actions/Admin/Info.php:197-213,269-281`, `app/Support/Rules.php:124-139`, `app/Livewire/Actions/Admin/Settings.php:268-271`

- **Apa ini:** Toggle `segera → tutup` menyimpan `previous_status`, tetapi daftar field ekspor/impor tidak memuatnya.
- **Masalah:** Setelah restore, toggle “Aktifkan” memakai fallback `'buka'`, jadi status publik berubah dari “Segera Berakhir” menjadi “Sedang Dibuka”.
- **Perbaikan:** tambahkan `previous_status` ke map ekspor `Info::export()`, aturan `Rules::informationRow()`, map impor, dan `pickFields()` Backup.
- **Jika diabaikan:** cadangan tidak benar-benar memulihkan state aplikasi.

### 7. Form publik bisa membuat duplikat saat submit paralel

**Lokasi:** `app/Livewire/Actions/Join.php:29-71`, `app/Livewire/Actions/Businesses.php:89-152`

- **Apa ini:** `tooManyAttempts()` dicek, data ditulis, baru `RateLimiter::hit()` dipanggil. Flag `$submitted` hanya milik satu komponen.
- **Masalah:** Dua tab dengan IP sama lolos batas sebelum ada yang `hit()`, lalu dua baris pendaftaran/pengajuan identik masuk inbox. Tidak ada unique index yang menahan.
- **Perbaikan:** panggil `hit()` lebih dulu dan pakai hasilnya sebagai penentu; untuk jaminan DB tambahkan unique pada kolom normalisasi.
- **Jika diabaikan:** admin memproses pengajuan yang sama dua kali.

---

## Should fix

### 8. Empat daftar admin kehilangan search/filter saat pindah halaman

**Lokasi:** `app/Livewire/Actions/Admin/Businesses.php:220-229`, `Info.php:334-340`, `Registrations.php:102-111`, `Submissions.php:288-297`, `vendor/livewire/livewire/src/Features/SupportPagination/SupportPagination.php:31-34`

- **Apa ini:** Keempat komponen memanggil `paginate(25)` tanpa trait `WithPagination`, sehingga hook Livewire di-skip dan blade memakai link pagination Laravel biasa.
- **Masalah:** Cari `kopi` lalu klik halaman 2 → full reload, keyword hilang; berlaku juga untuk filter status.
- **Perbaikan:** tambah `use Livewire\WithPagination;` pada keempat komponen; blade tidak perlu diubah.
- **Jika diabaikan:** pencarian terasa rusak di semua inbox admin.

### 9. Restore cadangan menimpa `created_at`/`updated_at`

**Lokasi:** `app/Livewire/Actions/Admin/Settings.php:56-63,232-330`

- **Apa ini:** Ekspor menyertakan timestamp lewat `toArray()`, tetapi semua `pickFields()` membuangnya.
- **Masalah:** Ekspor hari ini, impor besok → tanggal berubah ke besok; urutan `latest()` dan beranda ikut berubah permanen.
- **Perbaikan:** setelah `updateOrCreate`, `forceFill()` kedua timestamp dari payload lalu `save()`.
- **Jika diabaikan:** jejak waktu asli hilang dari CSV dan tampilan.

### 10. Siklus file masih meninggalkan file yatim

**Lokasi:** `app/Livewire/Actions/Admin/Info.php:79-95,135-145`, `Gallery.php:164-172`, `Settings.php:184-224`, `Submissions.php:218-238`, `app/Support/Media.php:79-88`

- **Apa ini:** Banner disimpan sebelum DB write, hapus album/info memakai path tanpa pengecekan pemakai lain, dan `referencedBusinessPaths()` tidak memasukkan `businesses.logo`.
- **Masalah:** Update gagal → banner tetap ada; dua album memakai path sama → menghapus satu merusak yang lain; publish ulang pengajuan menyisakan foto lama.
- **Perbaikan:** seragamkan lewat `Media::transactionWithFiles()` + `Media::delete($paths, $keep)`, kumpulkan path lama sebelum delete, dan tambahkan logo ke daftar referensi.
- **Jika diabaikan:** storage dan DB tidak sinkron; gambar lama masih bisa diakses.

### 11. Validasi impor lebih longgar daripada form

**Lokasi:** `app/Support/Rules.php:68-108,124-152`, `app/Livewire/Actions/Admin/Team.php:499-552`, `config/database.php:58`

- **Apa ini:** `struktur.json` menerima `year:"20X6"`, `division:"VII"`, `numeral` duplikat, dan `sort_order` di luar jangkauan kolom.
- **Masalah:** Pengurus hasil impor tidak bisa diedit sampai angkatan diperbaiki manual; divisi tak dikenal jadi pengurus “hantu”; duplikat numeral memindahkan anggota ke divisi lain; MySQL strict meng-rollback impor karena `sort_order = 70000`.
- **Perbaikan:** samakan `year`/`whatsapp`/`sort_order` dengan aturan form, dan tolak divisi yang tidak ada di `$divisionByNumeral`.
- **Jika diabaikan:** impor berhasil tapi datanya tidak bisa dikelola dari UI.

### 12. Seeder menimpa kredensial dan mengabaikan env saat config di-cache

**Lokasi:** `database/seeders/HipmiSeeder.php:271,281-295,303-304`, `tests/Feature/SeederIdempotencyTest.php:20-27`, `README.md:53`

- **Apa ini:** `updateOrCreate` selalu menulis password, `must_change_password`, `role`, dan `is_active`; seeder memakai `env()`; test hanya membandingkan jumlah baris.
- **Masalah:** `db:seed` ulang mengunci semua admin dengan password acak baru dan mengaktifkan akun yang sengaja dinonaktifkan. Setelah `config:cache`, `SEED_ADMIN_PASSWORD`/kontak dari `.env` tidak terbaca.
- **Perbaikan:** `firstOrCreate` dan isi kredensial hanya saat user baru; baca lewat `config()`; jalankan seeder sebelum `config:cache`.
- **Jika diabaikan:** admin produksi ter-lockout dan tautan kontak publik hilang.

### 13. Petunjuk trusted proxy di README menyesatkan

**Lokasi:** `README.md:88`, `config/trustedproxy.php:8`, `bootstrap/app.php:15-22`, `app/Livewire/Actions/Join.php:29-31`

- **Apa ini:** README menyarankan mengatur `TRUSTED_PROXIES` hanya lewat env proses PHP-FPM.
- **Masalah:** `config:cache` sudah membekukan nilai dari `.env` saat cache dibuat; env FPM tidak mengubah config yang sudah di-cache. Jika `.env` kosong, semua pengunjung terlihat ber-IP proxy dan kuota 3 submit habis bersama.
- **Perbaikan:** isi `TRUSTED_PROXIES` di `.env` sebelum `config:cache`, lalu hapus kalimat tentang FPM tersebut.
- **Jika diabaikan:** rate limit form publik melindungi proxy, bukan pengunjung.

### 14. Klaim password bawaan salah dan login gagal tidak tercatat

**Lokasi:** `README.md:34`, `app/Livewire/Actions/Admin/Login.php:47-60`, `tests/Feature/AuditTrailTest.php`

- **Apa ini:** README mengatakan `hipmi2026` “tidak bisa lagi dipakai”, tetapi login hanya `Auth::attempt` biasa; kegagalan login tidak memanggil `AuditLog::record`.
- **Masalah:** Operator mengira celah sudah tertutup tanpa menjalankan `hipmi:reset-default-passwords`, dan 5 percobaan gagal per menit tidak meninggalkan jejak.
- **Perbaikan:** ubah kalimat menjadi “wajib di-reset manual”, tolak hash password lama, dan catat `LOGIN_FAILED` beserta satu test.
- **Jika diabaikan:** password default tetap masuk dan insiden brute force tidak bisa diselidiki.

### 15. Simpan review bisa hilang ditimpa request lain

**Lokasi:** `app/Livewire/Actions/Admin/Submissions.php:137-195`

- **Apa ini:** `$original` dibaca sebelum transaksi; dua admin bisa menyimpan foto/deskripsi berbeda hampir bersamaan.
- **Masalah:** Tulisan A hilang ditimpa B, dan file foto A tetap tersimpan tanpa referensi DB.
- **Perbaikan:** baca ulang submission dengan `lockForUpdate()` di dalam transaksi dan hitung diff file dari baris terkunci itu.
- **Jika diabaikan:** edit admin hilang dan storage terus membengkak.

### 16. Toggle dan tambah pengurus tidak atomik

**Lokasi:** `app/Livewire/Actions/Admin/Info.php:155-195`, `Registrations.php:24-35`, `Programs.php:86-98`, `Admin/Businesses.php:143-151`, `Team.php:359-400`

- **Apa ini:** Pola `findOrFail()` lalu `update()` dan `where()->exists()` lalu `create()` dilakukan tanpa kunci.
- **Masalah:** Dua klik “Tutup” menghasilkan dua log “menutup”; dua klik “Tambah dosen” menghasilkan dua dosen; `max(sort_order)+1` bisa bentrok.
- **Perbaikan:** gunakan update bersyarat (`WHERE status = ...`) dan `Cache::lock()` untuk operasi tambah.
- **Jika diabaikan:** status dan urutan menjadi tidak deterministik.

### 17. Dua halaman publik memuat semua baris tanpa batas

**Lokasi:** `app/Livewire/Actions/InformationPage.php:19,28-45`, `app/Livewire/Actions/Businesses.php:175-197`, `tests/Feature/QueryLimitTest.php:44-68`

- **Apa ini:** `/informasi` dan `/bisnis-umkm` mengambil seluruh data lalu menyisipkannya sebagai JSON di HTML; test batas query hanya mencakup `Home`.
- **Masalah:** 5.000 informasi menghasilkan HTML multi-MB dan query tanpa `LIMIT`, tidak tertangkap CI.
- **Perbaikan:** tambah `limit()`/paginasi dan test query serupa untuk kedua halaman.
- **Jika diabaikan:** halaman publik melambat seiring pertumbuhan konten.

### 18. CI hijau bukan jaminan kode yang dipakai aplikasi benar

**Lokasi:** `vite.config.js:10`, `resources/views/components/layouts/admin.blade.php:31,95`, `.github/workflows/lint.yml:39-40`, `tests.yml:50-51`, `tests/Feature/PublicFormRateLimitTest.php:10-32`, `tests/Feature/SuperAdminRaceTest.php:31-40`

- **Apa ini:** Vite hanya membangun `app.css`/`app.js`; aplikasi memuat `public/hipmi.js`/`hipmi.css` langsung. `lint.yml` tidak menjalankan Pint; test rate-limit memakai instance Livewire yang sama; test super-admin menonaktifkan actor sehingga guard tidak pernah tercapai.
- **Masalah:** syntax error di `hipmi.js` lolos build; jika pembatas diganti properti instance atau guard `activeCount < 2` dihapus, 82 test tetap hijau.
- **Perbaikan:** tambah `node --check resources/js/hipmi.js` + sinkronisasi `resources → public` di CI, jalankan Pint, dan perbaiki kedua test agar benar-benar menguji guard.
- **Jika diabaikan:** sidebar/lightbox bisa mati di produksi dan regresi keamanan tidak terdeteksi.

### 19. Angka dummy masih tampil di beranda

**Lokasi:** `resources/views/livewire/home.blade.php:25-29`

- **Apa ini:** Metrik `30+`, `6`, `24+`, `100%` ditulis hardcode, padahal data nyata berbeda (pengurus 36, proker 9).
- **Masalah:** Melanggar batasan “tanpa angka dummy” dan menyesatkan pengunjung.
- **Perbaikan:** ambil angka dari komponen `Home.php` yang sudah membatasi query, atau hapus blok metrik.
- **Jika diabaikan:** halaman depan menampilkan data yang tidak pernah diverifikasi.

---

## Nice to have

### 20. Waktu ditampilkan dalam UTC tanpa label

**Lokasi:** `config/app.php:70`, `.env.example`

- **Apa ini:** Timezone aplikasi tetap `UTC`, tidak ada `APP_TIMEZONE`.
- **Masalah:** Admin di WIB melihat “Tersimpan 04:30” padahal jam lokalnya 11:30; kolom “Waktu daftar” di CSV juga UTC tanpa keterangan.
- **Perbaikan:** tambah `APP_TIMEZONE=Asia/Jakarta` ke `.env`/`.env.example` dan baca di `config/app.php`.
- **Jika diabaikan:** pengguna salah menafsir waktu ekspor dan log.

---

## Area yang sudah benar

- Ekspor cadangan tidak memuat `users`, hash sandi, atau data login (`app/Livewire/Actions/Admin/Settings.php:52-64`).
- Index unik `business_id` sudah ada dan migrasi sengaja gagal bila ada duplikat lama.
- `booted()` + `addPersistentMiddleware()` sudah mengecek ulang otorisasi tiap request Livewire; akun nonaktif/belum ganti sandi tidak bisa memanggil aksi admin.
- Trusted proxy sudah menangani `config:cache`, wildcard `*`, dan fallback console di kode (yang salah hanya petunjuk README-nya).
- Constraint Livewire konsisten: `composer.json` `^4.0`, terkunci `v4.4.8`.
- Transaksi + `lockForUpdate()` sudah ada pada publish pengajuan, meski guard statusnya masih perlu dipindah ke dalam transaksi.
- CSV sudah memberi prefix `'` untuk nilai diawali `= + - @ Tab CR`.
- Keputusan owner dihormati: tidak ada mass-format Pint, gate `pint --test` tidak dipaksakan, dan refaktor Team sengaja dilewati.

---

## Verdict

Yang paling mendesak adalah dua jalur penghapusan file arbitrari (#1, #2) dan view Audit yang belum ter-commit (#3). Perbaiki itu sebelum melanjutkan fase visual apa pun.

**Lean:** -3 dependencies possible (`laravel/pail`, `laravel/sail`, `mockery/mockery` tidak dipakai); ~126 KB artefak HTML/CSS perbandingan bisa dihapus setelah analisis selesai.

**3 smaller items left out:** file `bootstrap/cache/services.php`/`packages.php` yang masih menyebut provider Volt (bersih dengan `optimize:clear`), `hipmiAddModule` yang mencap “Tersimpan” sebelum server menjawab, dan duplikasi CSS di `perbandingan/hipmi-after.css`.

**Not checked:** test/migrasi/build tidak dijalankan dan server tidak dibuka (proses `artisan serve` sedang berhenti); tidak ada pengujian browser langsung; ~60 file modifikasi milik owner di working tree tidak disentuh. Temuan #1–#2 diverifikasi statis sampai ke `unlink()` Flysystem, bukan dengan eksploitasi nyata.
