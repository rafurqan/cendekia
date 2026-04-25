# 16 — Testing Documentation

> **Focus:** Baseline testing untuk phase 1 core foundation
> **Last Updated:** 2026-04-23

---

## Tujuan

Dokumen ini menjelaskan bagaimana tahap awal setup diuji, apa yang sudah tervalidasi, dan apa yang perlu dites ulang setelah environment PostgreSQL lokal final.

---

## Yang Sudah Diuji

### Bootstrap
- Laravel app berhasil dibuat
- Composer dependencies berhasil diinstall
- NPM dependencies berhasil diinstall
- Vite build berhasil dijalankan

### Auth Scaffold
- Breeze Livewire scaffold berhasil diinstall
- Route auth dasar berhasil dibuat
- Halaman auth dasar tersedia melalui test bawaan Breeze
- forgot password web sekarang diuji dengan flow password sementara via RabbitMQ, tanpa reset token page

### Package Integration
- `spatie/laravel-permission` berhasil terinstall
- config permission berhasil dipublish
- migration permission berhasil digenerate

### Project Skill Validation
- skill project lokal berhasil dibuat di `.codex/skills`
- metadata `SKILL.md` dan `agents/openai.yaml` untuk skill lokal tervalidasi manual
- install skill external ke repo berhasil dijalankan

### Project Baseline Alignment
- `README.md` sudah diperbarui agar sesuai dengan project nyata, bukan skeleton Laravel default
- `composer.json` sudah diperbarui dengan identitas project dan script quality baseline

### Local Environment Verification
- `.env` aktif sudah diverifikasi membaca PostgreSQL
- `.env` aktif sudah diverifikasi membaca Redis
- config media disk sudah diverifikasi membaca `r2`
- adapter S3 Flysystem sekarang sudah terpasang dan terbaca oleh Laravel
- timezone aplikasi sudah diperbarui agar membaca `APP_TIMEZONE`
- migration dan seeder dijalankan ke PostgreSQL lokal
- seeded admin diverifikasi tersedia setelah seeding
- seeded admin diverifikasi tertaut ke `staff_profiles`
- seeder dummy staff diverifikasi membuat data contoh staf untuk local/dev
- daftar role baseline diverifikasi tersedia setelah seeding
- public registration ditutup
- login menyimpan metadata terakhir login
- forgot password sekarang diuji:
  - generate password sementara acak
  - hash password tersimpan ke DB
  - token API aktif dicabut
  - pesan email dipublish ke RabbitMQ
  - rate limit permintaan reset dasar
- handler email RabbitMQ sekarang diuji untuk memastikan payload valid benar-benar mengirim mailable
- auth API foundation sudah diuji:
  - login
  - access token expired
  - refresh token rotation
  - me endpoint
  - logout revoke
- user management baseline punya test akses dan CRUD awal
- user dengan `must_change_password` punya test advisory banner dasar
- staff master data seeder sekarang diuji lewat migrate/seed dan staff management test
- teacher master data seeder sekarang diuji lewat migrate/seed dan teacher management test
- storage media sekarang diuji tetap aman lewat fake disk pada test upload staf
- koneksi bucket R2 sudah diuji dengan probe object sederhana:
  - upload file kecil
  - verifikasi object exists
  - delete object kembali
- role management punya test akses, create role, dan locked role rule
- permission catalog punya test akses, search, filter, dan pagination
- user management punya test search, role/status filter, dan per-page
- role management punya test search dan per-page
- query result object punya unit test untuk pagination dan single result
- breadcrumb admin punya unit test untuk route penting
- audit log management punya test akses, filter kategori, dan search
- auth web dan auth API sekarang mengeluarkan activity event yang dipersist ke audit log
- identity user polymorph punya test create, update, dan rotasi saat role berubah
- build frontend baru diverifikasi ulang setelah perubahan shell admin modular
- staff management sekarang punya test:
  - akses halaman
  - akses halaman create dan edit terpisah
  - create data staf dengan master data + upload foto
  - update data staf dari dedicated edit page
  - search dan filter
- teacher management sekarang punya test:
  - akses halaman
  - akses halaman create dan edit terpisah
  - create data guru dengan master data + upload foto
  - update data guru dari dedicated edit page
  - search dan filter
- PPDB web settings sekarang punya test:
  - akses halaman admin `Pengaturan Web`
  - auto-create default settings per instansi
  - simpan profil PPDB per instansi
  - simpan alur pendaftaran `Beranda` dengan ilustrasi dan switch tampilkan
  - simpan `Jadwal` dengan kuota global/per jalur, biaya global/per jurusan, dan jenis tagihan
  - simpan `Status Kustom` dengan sisip urutan
  - simpan `Formulir Kustom`, termasuk field tipe `Pilihan`
  - simpan master `Program Khusus` dan `Daftar Ulang`
  - simpan konten fleksibel `Persyaratan` dan `Informasi`
  - render halaman preview publik + tracking kunjungan
- PPDB registration sekarang punya test:
  - render form publik berdasarkan setting instansi
  - submit pendaftaran publik dan simpan hasilnya
  - tampilkan hasil submit di halaman admin `Data Pendaftar`

---

## Command Verifikasi yang Sudah Dipakai

```bash
php -v
composer --version
node -v
npm -v
php artisan --version
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --force
php artisan breeze:install livewire --no-interaction
npm install
npm run build
php artisan config:clear
php artisan migrate:fresh --seed
php artisan about
php artisan migrate:status
php artisan route:list
php artisan route:list --path=staff
php artisan route:list --path=teachers
php artisan route:list --path=audit-logs
php artisan route:list --path=forgot-password
php artisan route:list --name=ppdb
php artisan route:list --name=ppdb.public.show
php artisan route:list --name=ppdb.public.register
php artisan list | grep rabbitmq
php artisan tinker --execute="dump(config('cendekia.storage.media_disk'));"
php artisan tinker --execute="dump(class_exists('League\\\\Flysystem\\\\AwsS3V3\\\\AwsS3V3Adapter'));"
php artisan test tests/Feature/RabbitMq/RabbitMqEmailMessageHandlerTest.php
php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php
php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php
./vendor/bin/pint
php artisan test tests/Feature/Auth/PasswordResetTest.php
php artisan test
```

---

## Command Testing yang Harus Dipakai Setelah Env Lokal Final

### 1. Verifikasi konfigurasi aplikasi
```bash
php artisan about
php artisan config:clear
php artisan route:list
```

### 2. Jalankan migration dan seeder
```bash
php artisan migrate:fresh --seed
```

### 3. Jalankan test suite
```bash
php artisan test
```

### 4. Jalankan quality checks
```bash
./vendor/bin/pint --test
```

### 5. Verifikasi skill project
```bash
find .codex/skills -maxdepth 2 -type f | sort
```

### 6. Jalankan quality gate gabungan
```bash
composer qa
```

### 7. Verifikasi Redis
```bash
php artisan tinker --execute="dump(Illuminate\\Support\\Facades\\Redis::connection()->ping());"
```

### 8. Verifikasi seeded admin
```bash
php artisan tinker --execute="dump(App\\Models\\User::query()->where('email', env('SEED_ADMIN_EMAIL', 'admin@cendekia.local'))->first());"
```

---

## Hasil Verifikasi Terakhir

Validasi terakhir yang sudah lulus pada fase ini:

- `./vendor/bin/pint` → lulus
- `php artisan tinker --execute="dump(config('cendekia.storage.media_disk'));` → `r2`
- `php artisan tinker --execute="dump(class_exists('League\\\\Flysystem\\\\AwsS3V3\\\\AwsS3V3Adapter'));` → `true`
- `php artisan route:list` → route auth, profile, dashboard, `users.index`, `roles.index`, dan `permissions.index` terdaftar
- `php artisan route:list --path=staff` → route `staff.index`, `staff.create`, dan `staff.edit` terdaftar
- `php artisan route:list --path=teachers` → route `teachers.index`, `teachers.create`, dan `teachers.edit` terdaftar
- `php artisan route:list --name=ppdb` → route `ppdb.index`, `ppdb.web-settings`, `ppdb.applicants.index`, dan `ppdb.payments.index` terdaftar
- `php artisan route:list --name=ppdb.public.show` → route preview publik PPDB terdaftar
- `php artisan route:list --name=ppdb.public.register` → route GET/POST form pendaftaran publik PPDB per instansi terdaftar
- `php artisan route:list --path=api/v1/auth` → route `login`, `refresh`, `me`, dan `logout` terdaftar
- `php artisan route:list --path=audit-logs` → route `audit-logs.index` terdaftar
- `php artisan route:list --path=forgot-password` → route `password.request` terdaftar
- `php artisan list | grep rabbitmq` → command consumer email RabbitMQ terdaftar
- `npm run build` → lulus setelah perubahan shell admin
- `php artisan test tests/Feature/RabbitMq/RabbitMqEmailMessageHandlerTest.php` → `2 passed`
- `php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php` → `5 passed`, termasuk snapshot biaya dari setting dan konversi pendaftar menjadi siswa + kartu
- `php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php` → `6 passed`
- `php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php` → `8 passed`, `63 assertions`
- `php artisan test tests/Feature/Staff/StaffManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Permissions/PermissionCatalogTest.php` → `35 passed`, `234 assertions`
- `php artisan test tests/Feature/Staff/StaffManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Permissions/PermissionCatalogTest.php` → `37 passed`, `246 assertions`
- `php artisan test tests/Feature/Auth/PasswordResetTest.php` → `4 passed`
- smoke publish RabbitMQ lokal → lulus
- smoke consume RabbitMQ lokal dengan `mail.default=log` → lulus
- `php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php` → `11 passed`, `90 assertions`
- `php artisan test` → `95 passed`, `446 assertions`
- `php artisan migrate:fresh --seed` → lulus di PostgreSQL development database
- probe `Storage::disk('r2')` → `put`, `exists`, dan `delete` lulus

---

## Area yang Wajib Dites Ulang

Setelah PostgreSQL dan Redis final, lakukan tes ulang untuk:

- login user aktif
- blok login user inactive/suspended
- banner pengingat untuk user dengan password sementara
- API login/logout/refresh setelah ada perubahan auth policy
- forgot password
- publish pesan email password sementara ke RabbitMQ
- worker `php artisan rabbitmq:consume-emails` untuk mengirim email SMTP
- seeded admin login
- role assignment
- permission checks
- cache clearing setelah perubahan permission
- user CRUD admin dasar
- staff CRUD dasar termasuk upload foto dan nomor kartu
- navigasi halaman terpisah untuk staff create/edit
- loading overlay form dan skeleton list pada halaman staff
- teacher CRUD dasar termasuk upload foto dan nomor kartu
- navigasi halaman terpisah untuk teacher create/edit
- loading overlay form dan skeleton list pada halaman teacher
- route dan submenu PPDB di modul `Anggota`
- halaman `Pengaturan Web` PPDB beserta lazy default settings per instansi
- CRUD `Beranda` dengan ilustrasi gambar/lottie dan switch tampilkan
- CRUD `Jadwal` dengan kuota per jalur, biaya per jurusan, dan referensi `Jenis Tagihan`
- CRUD `Status Kustom` dengan sisip urutan
- sinkronisasi `Formulir Standar` dan `Formulir Kustom` terhadap render form publik
- editor blok `Persyaratan` dan `Informasi`
- referensi master `Jenis Tagihan` di `Program Khusus` dan `Daftar Ulang`
- halaman form pendaftaran publik PPDB per instansi
- submit pendaftaran publik dan penyimpanan ke tabel `ppdb_registrations`
- halaman admin `Data Pendaftar`, filter status, detail snapshot hasil submit, update status, catatan internal, reviewer, update pembayaran, dan konversi jadi siswa
- halaman preview publik PPDB dan tracking kunjungan landing page
- breadcrumb header pada halaman admin utama
- role CRUD dasar
- permission catalog filtering dan pagination
- audit log filtering dan sanitasi payload
- user identity sync saat role berganti
- loading overlay dan disable state pada form users, roles, profile, dan delete account modal
- skeleton loading pada halaman users, roles, permissions, audit logs, dan staff
- global UI lock layout untuk semua form `wire:submit`
- preview/public URL file dari R2 setelah `R2_URL` final diisi

---

## Kriteria Lulus Tahap Awal

Tahap awal setup dianggap lulus jika:

- migration jalan tanpa error di PostgreSQL
- seeder jalan tanpa error
- login berhasil
- user non-aktif ditolak
- user dengan password sementara tetap bisa masuk dan melihat banner pengingat
- test bawaan auth lulus
- test user management dasar lulus
- test role & permission management dasar lulus
- test staff management dasar lulus
- test teacher management dasar lulus
- test audit log baseline lulus
- test API auth foundation lulus
- build frontend lulus
- route utama aplikasi bisa diakses

---

## Catatan

- Pada tahap bootstrap awal, validasi database dilakukan dengan pendekatan scaffold default lebih dulu agar fondasi aplikasi bisa cepat hidup.
- Validasi environment lokal utama sekarang sudah dipindahkan ke PostgreSQL sebagai database development.
- Validator bawaan skill-creator belum bisa dipakai penuh di local environment ini karena modul Python `yaml` belum tersedia, sehingga validasi skill sementara dilakukan secara manual.
- Test suite proyek tetap memakai `sqlite :memory:` untuk lingkungan testing, sehingga aman dijalankan terpisah dari database development PostgreSQL.
- Middleware reset guard API ditambahkan untuk menghindari kebocoran state auth antar request dalam runtime persisten dan environment test.

## Administration Module Validation - 2026-04-25

Targeted commands:

```bash
rtk php artisan test tests/Feature/Administration/AdministrationModuleTest.php
rtk php artisan test tests/Feature/Permissions/PermissionCatalogTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Administration/AdministrationModuleTest.php
```

Latest result:

- `tests/Feature/Administration/AdministrationModuleTest.php`: `6 passed`, `48 assertions`, includes quick invoice payment workflow, invoice subroutes, and CSV invoice import
- combined permission/seeder/administration gate: `11 passed`, `152 assertions`

Validated coverage:

- semua route halaman Administrasi bisa dibuka oleh admin
- route Tagihan terpecah tervalidasi: Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- import Tagihan CSV tervalidasi: preview baris valid/gagal, import hanya baris siap, dan baris gagal tidak tersimpan
- sidebar dashboard menampilkan menu Administrasi aktif: Tagihan, Inventaris, Pengumuman, Donasi, Whatsapp, Buku Tamu
- submenu Tagihan tampil di navigasi: Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- admin bisa membuat tagihan dan buku tamu
- admin bisa membuat barang inventaris dan mencatat mutasi stok
- katalog permission tetap valid setelah permission Administrasi bertambah
- admin bisa mencatat pembayaran cepat pada tagihan dan status otomatis menjadi `Lunas` jika nominal terbayar memenuhi total tagihan
- breadcrumb khusus halaman Administrasi ter-render tanpa fallback generik

