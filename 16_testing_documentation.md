# 16 — Testing Documentation

> **Focus:** Baseline testing untuk phase 1 core foundation
> **Last Updated:** 2026-05-04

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
  - overlay loading viewport global mencakup aksi simpan/hapus utama di semua section `Pengaturan Web`
  - auto-create default settings per instansi
  - simpan profil PPDB per instansi
  - simpan alur pendaftaran `Beranda` dengan ilustrasi, urutan, dan status aktif/nonaktif
  - simpan `Jadwal` dengan kuota global/per jalur, biaya global/per jurusan, dan jenis tagihan
  - simpan `Status Kustom` dengan sisip urutan
  - simpan `Formulir Kustom`, termasuk field tipe `Pilihan`
  - simpan master `Program Khusus` dan `Daftar Ulang`
  - simpan konten fleksibel `Persyaratan` dan `Informasi`, termasuk rich text yang disanitasi sebelum tersimpan dan dirender publik
  - render halaman preview publik + tracking kunjungan
- PPDB registration sekarang punya test:
  - render form publik berdasarkan setting instansi
  - render wizard langkah pendaftaran publik beserta pilihan pengisi form
  - render section `Pembayaran` dengan metode publik `Tunai` dan `QRIS`
  - submit mode orang tua/wali setelah mengisi data pengisi lebih dulu
  - render dropdown wilayah provinsi sampai kelurahan/desa untuk data pengisi wali
  - render field master seperti kewarganegaraan, agama, pendidikan orang tua, dan pekerjaan orang tua sebagai dropdown
  - format uang publik sebagai Rupiah di UI tetapi tersimpan numeric
  - route publik PPDB untuk instansi nonaktif mengembalikan 404
  - submit pendaftaran publik dan simpan hasilnya
  - anti-spam honeypot menolak submit bot sederhana
  - upload file publik menolak ekstensi tidak aman
  - rate limiter membatasi submit form publik per instansi dan IP
  - tampilkan hasil submit di halaman admin `Data Pendaftar`
  - submit pendaftaran publik menghasilkan nomor invoice, token akses invoice, dan metode pembayaran pilihan
  - redirect submit publik menuju halaman invoice pendaftar
  - halaman invoice publik wajib memakai token akses `key`
  - halaman invoice publik menampilkan nomor pendaftaran, nomor invoice, komposisi tagihan, total tagihan, minimum bayar, dan metode pembayaran
  - pendaftar dapat mengganti metode pembayaran dari halaman invoice selama belum ada pembayaran tercatat
  - perubahan metode pembayaran ditolak setelah pembayaran tercatat
  - halaman cek status publik dapat membaca nomor pendaftaran dan menampilkan timeline berdasarkan tahapan aktif `Beranda`
  - tahapan aktif dari `Beranda` dapat dipilih admin sebagai status pendaftar
  - tahapan nonaktif dari `Beranda` tidak tampil pada timeline publik dan tidak menjadi opsi status admin
  - halaman cek status publik menampilkan invoice ringkas tanpa mengekspos token invoice
  - ringkasan `Daftar Ulang` publik dan admin menampilkan komposisi biaya sesuai jurusan, total biaya, serta kelengkapan data wajib dari snapshot form
  - buka halaman admin `Pembayaran PPDB`
  - catat pembayaran PPDB dari halaman `Pembayaran PPDB`
  - catat pembayaran PPDB dari detail `Data Pendaftar`
  - void pembayaran PPDB dengan alasan
  - sinkronisasi jurnal Finance untuk pembayaran PPDB dan jurnal pembalik saat void
  - audit log untuk submit publik, update workflow, pembayaran, void, dan konversi siswa
- Academic module sekarang punya test:
  - akses halaman `Akademik > Ringkasan`
  - akses halaman `Akademik > Kelas`
  - akses halaman `Akademik > Mata Pelajaran`
  - akses halaman `Akademik > Jadwal`
  - akses halaman `Akademik > Presensi` untuk rekap siswa, guru/staf, guru mapel, dan input presensi
  - akses halaman `Akademik > Presensi Kegiatan`
  - akses halaman `Akademik > Tugas`
  - akses halaman `Akademik > Kalender Akademik`
  - akses halaman `Akademik > Rapor Siswa`
  - ringkasan akademik menampilkan kelas, mata pelajaran, dan rekap guru mapel
  - rekap presensi memisahkan tab siswa, guru & staf, dan guru mapel
  - halaman OCR Akademik tersisa menampilkan data seeded khusus, bukan halaman gabungan
  - route, breadcrumb, permission, dan baseline seeder akademik ikut tervalidasi
  - CRUD `Master Kelas Instansi` lewat modal create/edit, toggle status, dan delete aman ikut tervalidasi
  - CRUD `Kelas Tahun Ajaran` lewat modal create/edit, toggle status, dan delete aman ikut tervalidasi
  - CRUD `Jadwal Pelajaran` lewat modal create/edit, toggle status, dan delete aman ikut tervalidasi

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
php artisan route:list --name=ppdb.public.invoice
php artisan route:list --name=ppdb.public.status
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
- `php artisan route:list --name=ppdb.public.invoice` → route GET invoice publik dan POST ubah metode pembayaran invoice terdaftar
- `php artisan route:list --name=ppdb.public.status` → route cek status publik PPDB per nomor pendaftaran terdaftar
- `php artisan route:list --path=api/v1/auth` → route `login`, `refresh`, `me`, dan `logout` terdaftar
- `php artisan route:list --path=audit-logs` → route `audit-logs.index` terdaftar
- `php artisan route:list --path=forgot-password` → route `password.request` terdaftar
- `php artisan list | grep rabbitmq` → command consumer email RabbitMQ terdaftar
- `npm run build` → lulus setelah perubahan shell admin
- `php artisan test tests/Feature/RabbitMq/RabbitMqEmailMessageHandlerTest.php` → `2 passed`
- `php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php` → `19 passed`, `224 assertions`, termasuk wizard form publik, mode pengisi orang tua/wali, dropdown wilayah, master dropdown, money input, section pembayaran publik, nomor invoice, akses invoice berbasis token, ubah metode pembayaran sebelum bayar, cek status publik per nomor pendaftaran, ringkasan daftar ulang publik/admin, alur status dari Beranda, snapshot komposisi biaya dari setting, halaman Pembayaran PPDB, ledger pembayaran, void pembayaran, jurnal finance, dan konversi pendaftar menjadi siswa + kartu
- `php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php` → `8 passed`, `109 assertions`
- `php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php` → `27 passed`, `333 assertions`
- `php artisan test tests/Feature/Staff/StaffManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Permissions/PermissionCatalogTest.php` → `35 passed`, `234 assertions`
- `php artisan test tests/Feature/Staff/StaffManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Permissions/PermissionCatalogTest.php` → `37 passed`, `246 assertions`
- `php artisan test tests/Feature/Auth/PasswordResetTest.php` → `4 passed`
- smoke publish RabbitMQ lokal → lulus
- smoke consume RabbitMQ lokal dengan `mail.default=log` → lulus
- `php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php` → `11 passed`, `90 assertions`
- `php artisan test` → `95 passed`, `446 assertions`
- `rtk proxy php artisan migrate` → migration `2026_04_26_013000_add_void_fields_to_administration_invoice_payments_table` lulus di PostgreSQL development database
- `rtk ./vendor/bin/pint --test` → lulus setelah void ledger pembayaran
- `rtk php artisan test tests/Feature/Administration/AdministrationModuleTest.php tests/Feature/Finance/FinanceOverviewTest.php` → `14 passed`, `90 assertions`
- `rtk php artisan test` → `110 passed`, `563 assertions`
- `rtk npm run build` → lulus setelah UI void pembayaran
- `rtk php artisan migrate --force` → migration `2026_04_26_030000_create_ppdb_registration_payments_table` lulus di PostgreSQL development database
- `rtk php artisan db:seed --class=FinanceFoundationSeeder --force` → akun default Finance diperbarui termasuk `PEND-PPDB-{INSTANSI}`
- `rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php` → `35 passed`, `374 assertions`
- `rtk php artisan test tests/Feature/Security/SecurityHeadersTest.php` → `2 passed`, `13 assertions`
- `rtk php artisan test` → `134 passed`, `863 assertions`
- `rtk npm run build` → lulus setelah halaman Pembayaran PPDB Livewire
- `rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php` → `19 passed`, `224 assertions` setelah PPDB public security hardening, invoice publik, cek status publik, dan ringkasan daftar ulang
- `rtk ./vendor/bin/pint --test` → lulus setelah PPDB public security hardening
- `rtk php artisan route:list --name=ppdb.public.invoice` → route GET invoice publik dan POST ubah metode pembayaran invoice terdaftar
- `rtk php artisan route:list --name=ppdb.public.status` → route cek status publik PPDB per nomor pendaftaran terdaftar
- `rtk php artisan migrate --force` → migration `2026_04_26_040000_add_invoice_and_preferred_payment_to_ppdb_registrations_table` lulus di PostgreSQL development database
- `rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php` → `27 passed`, `333 assertions`
- `rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php` → `35 passed`, `374 assertions`
- `rtk npm run build` → lulus setelah invoice publik PPDB
- `rtk ./vendor/bin/pint --test` → lulus setelah invoice publik PPDB
- `rtk php artisan test` → `134 passed`, `863 assertions`
- `rtk php artisan route:list --name=academic` → route `academic.index`, `academic.classes.index`, `academic.subjects.index`, `academic.schedules.index`, `academic.attendances.index`, `academic.attendances.students`, `academic.attendances.staff`, `academic.attendances.subjects`, dan `academic.attendances.entry` terdaftar
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php` → `7 passed`, `40 assertions`
- `rtk php artisan test tests/Feature/Database/SeederBaselineTest.php tests/Unit/Support/AdminBreadcrumbsTest.php` → `5 passed`, `112 assertions`
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Security/SecurityHeadersTest.php` → `9 passed`, `53 assertions`
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php` → `42 passed`, `414 assertions`
- `rtk npm run build` → lulus setelah halaman Jadwal dan Input Presensi Akademik
- `rtk ./vendor/bin/pint --test` → lulus setelah halaman Jadwal dan Input Presensi Akademik
- `rtk php artisan test` → `138 passed`, `885 assertions`
- `rtk php artisan db:seed --class=RolesAndPermissionsSeeder` → permission akademik tersinkron ulang ke database lokal
- `rtk php artisan tinker --execute="..."` → `academic.view` dan `academic.manage` ada di database; role `admin` memiliki keduanya
- `rtk php artisan test tests/Unit/Support/AdminNavigationTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Feature/Academic/AcademicModuleTest.php` → `17 passed`, `97 assertions`
- `rtk ./vendor/bin/pint --test app/Support/AdminNavigation.php tests/Feature/Support/AdminNavigationStateTest.php tests/Unit/Support/AdminNavigationTest.php` → lulus setelah perbaikan active state route Akademik
- `rtk php artisan test` → `148 passed`, `942 assertions`
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php` → `9 passed`, `66 assertions`
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Unit/Support/AdminNavigationTest.php tests/Unit/Support/AdminBreadcrumbsTest.php` → `22 passed`, `119 assertions`
- `rtk npm run build` → lulus setelah pemisahan halaman submenu Akademik
- `rtk php artisan test` → `149 passed`, `960 assertions`
- `rtk php artisan route:list --name=academic` → 13 route akademik terdaftar, termasuk `academic.activity-attendances.index`, `academic.assignments.index`, `academic.calendar.index`, dan `academic.report-cards.index`
- `rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Feature/Database/SeederBaselineTest.php` → `17 passed`, `261 assertions`
- `rtk ./vendor/bin/pint` → merapikan import test Akademik
- `rtk npm run build` → lulus setelah halaman OCR Akademik tersisa
- `rtk php artisan test` → `151 passed`, `1007 assertions`
- `rtk php artisan migrate --force` → migration `2026_04_26_062000_create_academic_remaining_foundation_tables` lulus di database development
- `rtk php artisan db:seed --class=AcademicModuleSeeder --force` → seeder akademik lulus di database development
- `php artisan migrate:fresh --seed` → lulus di PostgreSQL development database
- probe `Storage::disk('r2')` → `put`, `exists`, dan `delete` lulus
- `rtk proxy ./vendor/bin/pint --test app/Livewire/Academic/ClassIndex.php app/Services/ClassroomManagementService.php app/Services/ClassroomTemplateManagementService.php tests/Feature/Academic/ClassroomManagementTest.php tests/Feature/Academic/ClassroomTemplateManagementTest.php tests/Feature/Academic/AcademicModuleTest.php` → lulus setelah pemisahan CRUD `Master Kelas` dan `Kelas Tahun Ajaran`
- `rtk test php artisan test tests/Feature/Academic/ClassroomManagementTest.php` → `3 passed`, `19 assertions`
- `rtk test php artisan test tests/Feature/Academic/ClassroomTemplateManagementTest.php tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php` → `23 passed`, `178 assertions`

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
- CRUD `Beranda` dengan ilustrasi gambar/lottie, urutan, dan status aktif/nonaktif
- CRUD `Jadwal` dengan kuota per jalur, biaya per jurusan, dan referensi `Jenis Tagihan`
- CRUD `Status Kustom` dengan sisip urutan
- sinkronisasi `Formulir Standar` dan `Formulir Kustom` terhadap render form publik
- editor blok `Persyaratan` dan `Informasi`
- referensi master `Jenis Tagihan` di `Program Khusus` dan `Daftar Ulang`
- halaman form pendaftaran publik PPDB per instansi
- wizard langkah form publik PPDB, indikator step, dan mode pengisi calon siswa/orang tua
- data pengisi orang tua/wali sebelum masuk ke data calon siswa
- dropdown wilayah publik untuk provinsi, kabupaten/kota, kecamatan, dan kelurahan/desa dengan fallback alamat
- dropdown form publik untuk field standar yang punya master/katalog opsi
- input `money` pada form publik, termasuk custom field `Uang`, format Rupiah, dan penyimpanan numeric
- submit pendaftaran publik dan penyimpanan ke tabel `ppdb_registrations`
- section pembayaran form publik, pilihan metode pembayaran awal, nomor invoice, dan halaman invoice publik
- akses invoice publik dengan token `key` serta penolakan token kosong/salah
- perubahan metode pembayaran invoice sebelum ada pembayaran dan penolakan perubahan setelah pembayaran tercatat
- halaman cek status publik berdasarkan nomor pendaftaran
- timeline publik yang mengikuti tahapan aktif dari `Beranda`
- status awal dan opsi update workflow admin mengikuti `Status Kustom` aktif dari `Pengaturan Web`, dengan fallback ke tahapan aktif dari `Beranda`
- status kustom nonaktif tidak muncul sebagai opsi update workflow admin
- permission `ppdb.status.update` mengizinkan perubahan status pendaftar seperti `Diterima`, `Ditolak`, atau status kustom aktif tanpa otomatis memberi akses validasi pembayaran
- permission `ppdb.payments.validate` mengizinkan validasi/catat pembayaran dan void pembayaran tanpa otomatis memberi akses perubahan status
- cek status publik tidak mengekspos token invoice
- halaman admin `Data Pendaftar`, filter status, detail snapshot hasil submit, update status, catatan internal, reviewer, catat pembayaran ledger, void pembayaran, dan konversi jadi siswa
- halaman admin `Pembayaran PPDB`, filter status bayar, form catat pembayaran, histori pembayaran, void dengan alasan, dan sinkronisasi jurnal Finance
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

## Administration + Finance Transaction Foundation Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Administration/AdministrationModuleTest.php
rtk php artisan test tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Administration/AdministrationModuleTest.php tests/Feature/Staff/StaffManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php
rtk php artisan test tests/Feature/Permissions/PermissionCatalogTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Administration/AdministrationModuleTest.php
rtk php artisan test tests/Feature/Administration/AdministrationModuleTest.php tests/Feature/Finance/FinanceOverviewTest.php
rtk ./vendor/bin/pint --test
rtk php artisan route:list --name=finance
rtk php artisan route:list --name=administration.invoices.template
rtk npm run build
```

Latest result:

- `tests/Feature/Finance/FinanceOverviewTest.php` + `tests/Feature/Administration/AdministrationModuleTest.php`: `17 passed`, `104 assertions`
- full suite `rtk php artisan test`: `110 passed`, `563 assertions`
- `rtk npm run build`: Vite build passed
- `rtk proxy php artisan migrate`: migration void payment ledger applied locally
- `tests/Feature/Administration/AdministrationModuleTest.php`: includes quick invoice payment workflow, partial payment ledger history, invoice payment void with reason, duplicate void rejection, invoice subroutes, CSV textarea import, CSV file upload import, and template download
- `rtk ./vendor/bin/pint --test`: passed
- combined permission/seeder/administration gate: `11 passed`, `152 assertions`
- `rtk php artisan route:list --name=finance`: route `finance.index` dan `finance.transactions.index` registered
- `rtk php artisan route:list --name=administration.invoices.template`: route `administration.invoices.template` registered
- `rtk npm run build`: Vite build passed

Validated coverage:

- semua route halaman Administrasi bisa dibuka oleh admin
- route Tagihan terpecah tervalidasi: Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- import Tagihan CSV tervalidasi: preview baris valid/gagal, upload file CSV, template unduhan, import hanya baris siap, dan baris gagal tidak tersimpan
- sidebar dashboard menampilkan menu Administrasi aktif: Tagihan, Inventaris, Pengumuman, Donasi, Whatsapp, Buku Tamu
- submenu Tagihan tampil di navigasi: Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- admin bisa membuat tagihan dan buku tamu
- admin bisa membuat barang inventaris dan mencatat mutasi stok
- katalog permission tetap valid setelah permission Administrasi bertambah
- admin bisa mencatat pembayaran cepat pada tagihan dan status otomatis menjadi `Lunas` jika nominal terbayar memenuhi total tagihan
- pembayaran bertahap tervalidasi sebagai ledger historis: beberapa pembayaran menambah `paid_amount` agregat dan membuat beberapa baris `administration_invoice_payments`
- void pembayaran tervalidasi: alasan wajib, transaksi yang dibatalkan menyimpan `voided_at`, `void_reason`, `voided_by`, agregat `paid_amount` tagihan dikoreksi, dan void ganda ditolak
- breadcrumb khusus halaman Administrasi ter-render tanpa fallback generik
- halaman `Keuangan > Ringkasan` bisa dibuka admin dan menampilkan saldo kas, jurnal terbaru, rekap tagihan, ledger pembayaran aktif, donasi aktif, serta rekap per instansi
- halaman `Keuangan > Transaksi` bisa dibuka admin dan menampilkan form transaksi, jurnal debit/kredit, filter, search, dan pagination
- transaksi kas manual tervalidasi: pemasukan menambah saldo kas, pengeluaran mengurangi saldo kas, dan dua-duanya membuat baris jurnal debit/kredit
- pembayaran tagihan administrasi otomatis membuat jurnal pemasukan finance; void pembayaran otomatis membuat jurnal koreksi pembalik dan saldo kas kembali terkoreksi

## PPDB Payment Ledger Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk php artisan test tests/Feature/Finance/FinanceOverviewTest.php
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php` + `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `27 passed`, `333 assertions`
- `tests/Feature/Finance/FinanceOverviewTest.php`: `6 passed`, `28 assertions`
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php` + `tests/Feature/Ppdb/PpdbRegistrationTest.php` + `tests/Feature/Finance/FinanceOverviewTest.php` + `tests/Feature/Security/SecurityHeadersTest.php`: `35 passed`, `374 assertions`
- full suite `rtk php artisan test`: `134 passed`, `863 assertions`
- `rtk npm run build`: Vite build passed

Additional PPDB security validation:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`
- form publik menolak instansi nonaktif
- form publik menolak honeypot terisi
- form publik menolak upload file dengan ekstensi tidak aman
- POST publik dibatasi oleh named limiter `ppdb-registration`
- audit log tercatat untuk submit, update workflow, pembayaran, void, dan konversi siswa

Validated coverage:

- route `ppdb.payments.index` membuka halaman `Pembayaran PPDB` dengan Livewire `Ppdb\PaymentsIndex`
- snapshot tagihan menyimpan `components` sebagai komposisi biaya yang ditampilkan di form publik dan detail admin
- detail `Data Pendaftar` menampilkan nomor pendaftaran, total tagihan, sisa tagihan, status bayar, dan komposisi biaya
- admin bisa mencatat pembayaran PPDB sebagai baris `ppdb_registration_payments`
- pembayaran PPDB mengubah agregat `paid_amount` dan `payment_status` pada `ppdb_registrations`
- pembayaran PPDB otomatis membuat jurnal Finance source `PpdbRegistrationPayment` dengan action `ppdb_payment_recorded`
- void pembayaran PPDB menyimpan `voided_at`, `void_reason`, dan membuat jurnal pembalik `ppdb_payment_voided`
- saldo kas kembali terkoreksi setelah pembayaran PPDB dibatalkan
- detail `Data Pendaftar` memakai alur catat pembayaran ledger yang sama dengan halaman `Pembayaran PPDB`

## PPDB Public Form Master Options Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php`: `8 passed`, `109 assertions`

Validated coverage:

- form publik merender field master seperti kewarganegaraan, agama, dan pekerjaan orang tua sebagai dropdown
- pekerjaan orang tua membaca master `occupations`
- field uang publik menerima format `Rp 3.500.000` dan tersimpan sebagai numeric integer
- custom field PPDB dengan jenis input `Uang` bisa dikonfigurasi dari Pengaturan Web
- custom field `Uang` ikut tersimpan sebagai numeric integer saat submit publik

## PPDB Public Registration Wizard Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk ./vendor/bin/pint --test
rtk npm run build
rtk php artisan test
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`
- `./vendor/bin/pint --test`: lulus
- `npm run build`: lulus
- full suite `php artisan test`: `134 passed`, `863 assertions`

Validated coverage:

- form publik menampilkan wizard per section dengan stepper kiri, indikator langkah aktif, total langkah, dan daftar semua langkah
- panel form aktif memiliki target konten khusus untuk auto-scroll saat pendaftar pindah langkah
- field inti bawaan sistem digabung ke section standar `Data Diri Calon Siswa`, sehingga tidak ada step `Data Diri Calon Siswa` dan `Formulir Data Diri Calon Siswa` yang terpisah
- field kustom dengan kategori yang cocok ke section standar digabung ke section standar, bukan dibuat sebagai section duplikat
- contoh tervalidasi: `Kegiatan Anak di Luar Sekolah` kategori `Data Diri Calon Siswa` masuk ke `Data Diri Calon Siswa`
- langkah pertama memilih pengisi form: calon siswa sendiri atau orang tua/wali
- mode orang tua/wali mewajibkan nama, no HP, dan alamat pengisi sebelum lanjut ke data calon siswa
- field wilayah pengisi wali tersedia dari provinsi sampai kelurahan/desa dan aman sebagai opsional bila API wilayah tidak tersedia
- copy section publik memakai bahasa pendaftar/panitia, bukan catatan internal developer
- fallback tanpa JavaScript tetap memungkinkan semua section dibaca dan form dikirim

## PPDB Public Invoice Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`

Validated coverage:

- form publik merender section `Pembayaran` sebagai langkah pendaftaran
- pendaftar hanya melihat metode yang saat ini tersedia untuk publik: `Tunai` dan `QRIS`
- submit publik membuat `registration_number`, `invoice_number`, `invoice_access_token`, dan `preferred_payment_method`
- submit publik redirect ke halaman invoice dengan token akses `key`
- invoice publik tanpa token atau dengan token salah mengembalikan 404
- invoice publik menampilkan nomor invoice, nomor pendaftaran, komposisi tagihan, total tagihan, minimum bayar, dan metode pembayaran
- pendaftar dapat mengganti metode pembayaran dari invoice selama pembayaran belum tercatat
- metode pembayaran tidak dapat diubah setelah pembayaran tercatat
- update metode pembayaran invoice dicatat ke audit log

## PPDB Daftar Ulang Operational Summary Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php
rtk npm run build
rtk ./vendor/bin/pint --test
rtk php artisan test
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `19 passed`, `224 assertions`
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php` + `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `27 passed`, `333 assertions`
- PPDB + Finance + Security gate: `35 passed`, `374 assertions`
- full suite `php artisan test`: `134 passed`, `863 assertions`
- `npm run build`: lulus
- `./vendor/bin/pint --test`: lulus

Validated coverage:

- halaman status publik menampilkan `Daftar Ulang` untuk pendaftar yang sudah diterima
- komponen biaya daftar ulang mengikuti konfigurasi `Pengaturan Web > Daftar Ulang`
- komponen biaya yang spesifik jurusan hanya muncul untuk jurusan pendaftar yang sesuai
- total biaya daftar ulang dihitung dari komponen umum dan komponen jurusan pendaftar
- kelengkapan data wajib dihitung dari `form_schema_snapshot` dan `submitted_data`
- halaman status publik tetap tidak mengekspos `invoice_access_token`
- detail admin `Data Pendaftar` menampilkan `Ringkasan Daftar Ulang` dengan biaya dan data wajib yang belum lengkap
- ledger pembayaran aktif tetap memproses tagihan pendaftaran PPDB, bukan tagihan daftar ulang terpisah

## PPDB Requirements & Information Rich Text Validation - 2026-04-26

Targeted commands:

```bash
rtk php -l app/Support/Ppdb/RichTextContent.php
rtk php -l app/Livewire/Ppdb/WebSettings.php
rtk php -l app/Services/PpdbWebSettingsService.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php
rtk npm run build
rtk ./vendor/bin/pint --test
rtk php artisan test
```

Latest result:

- syntax check `RichTextContent`, `WebSettings`, dan `PpdbWebSettingsService`: lulus
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php`: `8 passed`, `109 assertions`
- `tests/Feature/Ppdb/PpdbWebSettingsTest.php` + `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `27 passed`, `333 assertions`
- PPDB + Finance + Security gate: `35 passed`, `374 assertions`
- full suite `php artisan test`: `134 passed`, `863 assertions`
- `npm run build`: lulus
- `./vendor/bin/pint --test`: lulus

Validated coverage:

- blok teks `Persyaratan` dan `Informasi` bisa menyimpan heading, paragraf, list, link aman, dan blockquote
- HTML editor disanitasi sebelum tersimpan pada setting per instansi
- link `javascript:`, atribut event seperti `onclick`, dan tag `script` tidak ikut tersimpan atau tampil di website publik
- halaman publik PPDB merender konten rich text yang sudah disanitasi dengan style `.ppdb-rich-content`

## PPDB Custom Workflow Status Validation - 2026-05-04

Targeted commands:

```bash
rtk test php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test
```

Latest result:

- PPDB registration + web settings: `31 passed`, `365 assertions`
- `./vendor/bin/pint --test`: lulus
- full suite `php artisan test`: `230 passed`, `1568 assertions`

Validated coverage:

- `Status Kustom` aktif dari `Pengaturan Web` menjadi sumber status awal pendaftaran publik
- admin `Data Pendaftar` bisa memindahkan pendaftar ke status kustom aktif
- status kustom nonaktif tidak muncul sebagai opsi workflow admin
- bila status kustom belum dikonfigurasi, workflow tetap bisa memakai tahapan aktif dari `Beranda`

## PPDB Granular Status and Payment Access Validation - 2026-05-04

Targeted commands:

```bash
rtk test php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk test php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test
```

Latest result:

- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `25 passed`, `273 assertions`
- PPDB registration + web settings: `33 passed`, `382 assertions`
- `./vendor/bin/pint --test`: lulus
- full suite `php artisan test`: `232 passed`, `1589 assertions`

Validated coverage:

- operator dengan `ppdb.status.update` dapat mengubah status pendaftar ke `Diterima` tanpa melihat form validasi pembayaran
- operator dengan `ppdb.payments.validate` dapat mencatat pembayaran PPDB tanpa melihat form perubahan status
- permission lama `ppdb.update` tetap dipakai sebagai akses penuh untuk status, pembayaran, void, dan konversi siswa

## Academic Foundation, Schedule & Attendance Recap Validation - 2026-04-26

Targeted commands:

```bash
rtk php -l app/Livewire/Academic/Overview.php
rtk php -l app/Livewire/Academic/AttendanceIndex.php
rtk php -l app/Livewire/Academic/AttendanceEntry.php
rtk php -l app/Livewire/Academic/ScheduleIndex.php
rtk php -l app/Models/AcademicAttendance.php
rtk php -l app/Models/AcademicSubject.php
rtk php -l app/Models/AcademicSchedule.php
rtk php -l app/Services/AcademicAttendanceEntryService.php
rtk php -l tests/Feature/Academic/AcademicModuleTest.php
rtk php artisan route:list --name=academic
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php
rtk php artisan test tests/Feature/Database/SeederBaselineTest.php tests/Unit/Support/AdminBreadcrumbsTest.php
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Security/SecurityHeadersTest.php
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Finance/FinanceOverviewTest.php tests/Feature/Security/SecurityHeadersTest.php
rtk npm run build
rtk ./vendor/bin/pint --test
rtk php artisan test
rtk php artisan migrate --force
rtk php artisan db:seed --class=AcademicModuleSeeder --force
```

Latest result:

- syntax check model, Livewire component, dan test Akademik: lulus
- route `academic.index`, `academic.classes.index`, `academic.subjects.index`, `academic.schedules.index`, `academic.attendances.index`, `academic.attendances.students`, `academic.attendances.staff`, `academic.attendances.subjects`, dan `academic.attendances.entry`: terdaftar
- `tests/Feature/Academic/AcademicModuleTest.php`: `9 passed`, `66 assertions`
- Academic/navigation targeted gate: `22 passed`, `119 assertions`
- full suite `php artisan test`: `149 passed`, `960 assertions`
- `npm run build`: lulus
- `./vendor/bin/pint --test`: lulus
- migration `2026_04_26_050000_create_academic_module_tables`, `2026_04_26_060000_create_academic_schedules_table`, dan `2026_04_26_061000_add_schedule_to_academic_attendances_table`: lulus di database development
- `AcademicModuleSeeder`: lulus di database development

Validated coverage:

- halaman `Akademik > Ringkasan` dapat dibuka oleh user berizin dan memuat Livewire `Academic\Overview`
- halaman `Akademik > Kelas` dapat dibuka oleh user berizin dan memuat Livewire `Academic\ClassIndex`
- halaman `Akademik > Mata Pelajaran` dapat dibuka oleh user berizin dan memuat Livewire `Academic\SubjectIndex`
- halaman `Akademik > Jadwal` dapat dibuka oleh user berizin dan memuat Livewire `Academic\ScheduleIndex`
- halaman `Akademik > Rekap Siswa`, `Rekap Guru & Staf`, dan `Rekap Guru Mapel` dapat dibuka oleh user berizin lewat route terpisah dan memuat Livewire `Academic\AttendanceIndex`
- halaman `Akademik > Input Presensi` dapat dibuka oleh user dengan `academic.manage` dan ditolak untuk user view-only
- ringkasan akademik menampilkan tahun ajaran, kelas aktif, mata pelajaran, dan rekap guru mapel bulan berjalan
- ringkasan akademik menampilkan jumlah jadwal mingguan dan cuplikan jadwal aktif
- jadwal akademik menampilkan slot mingguan serta bisa difilter berdasarkan hari dan guru
- input presensi dapat menyimpan presensi harian siswa dan presensi guru mapel yang terhubung ke jadwal
- rekap presensi memisahkan halaman siswa, guru & staf, dan guru mapel
- baseline `AcademicModuleSeeder` membuat master mata pelajaran awal dan jadwal contoh ketika guru dummy tersedia
- permission akademik masuk RBAC registry dan breadcrumb route akademik terselesaikan

## Academic Permission Sync & OCR Menu Validation - 2026-04-26

Targeted commands:

```bash
rtk php artisan db:seed --class=RolesAndPermissionsSeeder
rtk php artisan route:list --name=academic
rtk php -l app/Support/AdminNavigation.php
rtk php -l tests/Feature/Support/AdminNavigationStateTest.php
rtk php -l app/Livewire/Academic/ClassIndex.php
rtk php -l app/Livewire/Academic/SubjectIndex.php
rtk php -l app/Livewire/Academic/AttendanceIndex.php
rtk php -l app/Livewire/Academic/AttendanceEntry.php
rtk ./vendor/bin/pint --test app/Support/AdminNavigation.php tests/Feature/Support/AdminNavigationStateTest.php tests/Unit/Support/AdminNavigationTest.php
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Unit/Support/AdminNavigationTest.php
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Unit/Support/AdminNavigationTest.php tests/Unit/Support/AdminBreadcrumbsTest.php
rtk npm run build
rtk php artisan test
```

Latest result:

- `academic.view` dan `academic.manage` tersedia lagi di database lokal setelah `RolesAndPermissionsSeeder`
- role `admin` memiliki `academic.view` dan `academic.manage`
- route `academic.index`, `academic.classes.index`, `academic.subjects.index`, `academic.schedules.index`, `academic.attendances.index`, `academic.attendances.students`, `academic.attendances.staff`, `academic.attendances.subjects`, dan `academic.attendances.entry`: terdaftar
- targeted academic/navigation tests: `22 passed`, `119 assertions`
- full suite `php artisan test`: `149 passed`, `960 assertions`
- `npm run build`: lulus

Validated coverage:

- sidebar admin menampilkan kembali fitur Akademik yang sudah aktif: `Ringkasan`, `Kelas`, `Mata Pelajaran`, `Jadwal`, dan `Presensi`
- submenu `Presensi` memuat `Rekap Siswa`, `Rekap Guru & Staf`, `Rekap Guru Mapel`, dan `Input Presensi`
- submenu `Kelas`, `Mata Pelajaran`, `Rekap Siswa`, `Rekap Guru & Staf`, dan `Rekap Guru Mapel` membuka route/halaman khusus masing-masing
- route lama `/academic/attendances` melakukan redirect ke halaman `Rekap Siswa`
- active state sidebar Akademik mengikuti route khusus masing-masing submenu, bukan query pada halaman yang sama
- `Akademik > Input Presensi` membaca query `mode` sebagai state awal untuk mode input presensi
- catatan milestone ini sekarang superseded oleh validasi berikutnya: `Presensi Kegiatan`, `Tugas`, `Kalender Akademik`, dan `Rapor Siswa` sudah menjadi route/halaman baca-filter aktif

## Academic Remaining OCR Foundation Validation - 2026-04-26

Targeted commands:

```bash
rtk php -l app/Enums/AcademicAssignmentStatus.php
rtk php -l app/Enums/AcademicEventCategory.php
rtk php -l app/Enums/AcademicReportStatus.php
rtk php -l app/Livewire/Academic/ActivityAttendanceIndex.php
rtk php -l app/Livewire/Academic/AssignmentIndex.php
rtk php -l app/Livewire/Academic/CalendarIndex.php
rtk php -l app/Livewire/Academic/ReportCardIndex.php
rtk php -l database/migrations/2026_04_26_062000_create_academic_remaining_foundation_tables.php
rtk php -l database/seeders/AcademicModuleSeeder.php
rtk php artisan route:list --name=academic
rtk php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Support/AdminNavigationStateTest.php tests/Feature/Database/SeederBaselineTest.php
rtk ./vendor/bin/pint
rtk npm run build
rtk php artisan test
rtk php artisan migrate --force
rtk php artisan db:seed --class=AcademicModuleSeeder --force
```

Latest result:

- syntax check enum, Livewire component, migration, dan seeder Akademik tersisa: lulus
- route `academic.activity-attendances.index`, `academic.assignments.index`, `academic.calendar.index`, dan `academic.report-cards.index`: terdaftar
- targeted academic/navigation/seeder gate: `17 passed`, `261 assertions`
- full suite `php artisan test`: `151 passed`, `1007 assertions`
- `npm run build`: lulus
- `./vendor/bin/pint`: lulus setelah merapikan import test
- migration `2026_04_26_062000_create_academic_remaining_foundation_tables`: lulus di database development
- `AcademicModuleSeeder`: lulus di database development

Validated coverage:

- sidebar admin menampilkan `Presensi Kegiatan`, `Tugas`, `Kalender Akademik`, dan `Rapor Siswa` sebagai link aktif, bukan label `Segera`
- active state sidebar untuk empat item OCR tersisa mengikuti route masing-masing
- breadcrumb admin mengenali empat route OCR tersisa
- halaman `Akademik > Presensi Kegiatan` memuat Livewire `Academic\ActivityAttendanceIndex` dan data kegiatan seeded
- halaman `Akademik > Tugas` memuat Livewire `Academic\AssignmentIndex` dan data tugas seeded
- halaman `Akademik > Kalender Akademik` memuat Livewire `Academic\CalendarIndex` dan agenda seeded
- halaman `Akademik > Rapor Siswa` memuat Livewire `Academic\ReportCardIndex` dan rapor seeded
- baseline seeder membuat event, tugas, presensi kegiatan, dan rapor contoh

## Academic Institution and Classroom Relation Validation - 2026-04-27

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test app/Models/ClassroomTemplate.php app/Models/StudentClassroomAssignment.php app/Models/Classroom.php app/Models/Student.php app/Models/StaffInstitution.php app/Services/StudentManagementService.php app/Repositories/StudentRepository.php app/Livewire/Students/Form.php app/Livewire/Academic/SubjectIndex.php app/Livewire/Academic/ClassIndex.php app/Livewire/Academic/ScheduleIndex.php app/Livewire/Academic/AssignmentIndex.php app/Livewire/Academic/AttendanceEntry.php app/Livewire/Academic/AttendanceIndex.php resources/views/livewire/academic/class-index.blade.php resources/views/livewire/academic/subject-index.blade.php database/migrations/2026_04_27_090000_restructure_classrooms_and_student_assignments.php database/seeders/StudentMasterDataSeeder.php database/seeders/StudentDummySeeder.php database/seeders/TeacherDummySeeder.php database/seeders/AcademicModuleSeeder.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Database/SeederBaselineTest.php tests/Feature/Settings/MasterDataManagementTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php
rtk test php artisan test tests/Feature/Students/StudentManagementTest.php
rtk test php artisan test tests/Feature/Academic/AcademicModuleTest.php
rtk test php artisan test tests/Feature/Database/SeederBaselineTest.php
rtk test php artisan test tests/Feature/Settings/MasterDataManagementTest.php --filter=test_inactive_selected_classroom_stays_available_on_student_edit_form
rtk test php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php --filter=test_public_preview_page_renders_and_tracks_visit
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Students/StudentManagementTest.php`: `7 passed`, `28 assertions`
- `tests/Feature/Academic/AcademicModuleTest.php`: `10 passed`, `91 assertions`
- `tests/Feature/Database/SeederBaselineTest.php`: `1 passed`, `119 assertions`
- targeted regression:
  - `MasterDataManagementTest::test_inactive_selected_classroom_stays_available_on_student_edit_form`: lulus
  - `PpdbWebSettingsTest::test_public_preview_page_renders_and_tracks_visit`: lulus
- full suite `php artisan test`: `177 passed`, `1161 assertions`

Validated coverage:

- migrasi `2026_04_27_090000_restructure_classrooms_and_student_assignments` tervalidasi lewat full suite
- seed `StudentMasterDataSeeder` sekarang membuat master kelas per instansi dan kelas aktif per tahun ajaran yang tertaut ke `classroom_templates`
- seed `StudentDummySeeder` sekarang ikut membuat histori `student_classroom_assignments`
- create/update siswa sekarang menyimpan histori penempatan kelas aktif
- halaman `Akademik > Kelas` dan `Akademik > Mata Pelajaran` tidak lagi kosong hanya karena instansi aktif pertama tidak memiliki data
- filter kelas/mapel/jadwal/presensi sekarang menghormati konteks instansi tanpa memaksa default ke instansi tertentu
- preview PPDB dan form edit siswa tetap aman terhadap perubahan struktur kelas berbasis instansi

## Academic Schedule Management Validation - 2026-04-27

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test app/Livewire/Academic/ScheduleIndex.php resources/views/livewire/academic/schedule-index.blade.php resources/views/livewire/academic/class-index.blade.php tests/Feature/Academic/AcademicScheduleManagementTest.php tests/Feature/Academic/AcademicModuleTest.php
rtk test php artisan test tests/Feature/Academic/AcademicScheduleManagementTest.php tests/Feature/Academic/AcademicModuleTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Academic/AcademicScheduleManagementTest.php`: `15 passed`, `127 assertions`
- full suite `php artisan test`: `193 passed`, `1255 assertions`

Validated coverage:

- admin dapat menambah slot jadwal baru dari halaman `Akademik > Jadwal` lewat popup
- admin dapat membuka form tambah jadwal langsung dari konteks kelas tahun ajaran lewat query `institution`, `year`, `classroom`, dan `create=1`
- form tambah jadwal menampilkan opsi kelas tahun ajaran walau filter instansi belum dipilih
- pilihan mata pelajaran dan guru muncul setelah kelas dipilih pada form tambah jadwal
- tabel `Akademik > Kelas > Kelas Tahun Ajaran` menampilkan aksi `Tambah Jadwal`
- admin dapat mengubah slot jadwal yang ada tanpa memindahkan konteks kelas/tahun ajaran
- jadwal yang sudah dipakai presensi tetap bisa dinonaktifkan
- jadwal yang sudah dipakai presensi tidak bisa dihapus permanen
- jadwal yang belum dipakai bisa dihapus permanen
- halaman `Akademik > Jadwal` tetap menampilkan daftar mingguan dan filter hari/guru setelah UI CRUD ditambahkan

## Academic Classroom Student Assignment Validation - 2026-04-28

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test app/Services/ClassroomStudentAssignmentService.php app/Livewire/Academic/ClassroomStudentAssignment.php resources/views/livewire/academic/classroom-student-assignment.blade.php resources/views/academic/class-students.blade.php resources/views/livewire/academic/class-index.blade.php routes/web.php app/Support/AdminBreadcrumbs.php tests/Feature/Academic/ClassroomStudentAssignmentTest.php tests/Feature/Academic/AcademicModuleTest.php
rtk test php artisan test tests/Feature/Academic/ClassroomStudentAssignmentTest.php tests/Feature/Academic/ClassroomManagementTest.php tests/Feature/Academic/AcademicModuleTest.php
rtk proxy ./vendor/bin/pint --test app/Livewire/Academic/ClassIndex.php resources/views/livewire/academic/class-index.blade.php tests/Feature/Academic/AcademicModuleTest.php
rtk proxy php artisan route:list --name=academic.classes
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Academic/ClassroomStudentAssignmentTest.php tests/Feature/Academic/ClassroomManagementTest.php tests/Feature/Academic/AcademicModuleTest.php`: `16 passed`, `131 assertions`
- `php artisan route:list --name=academic.classes`: route `academic.classes.index` dan `academic.classes.students` terdaftar
- full suite `php artisan test`: `192 passed`, `1249 assertions`

Validated coverage:

- admin dapat membuka halaman penempatan siswa dari route kelas tahun ajaran
- tabel `Akademik > Kelas > Kelas Tahun Ajaran` menampilkan aksi `Atur Siswa`
- panel `Penempatan siswa per kelas tahun ajaran` dan tombol `Atur Penempatan Siswa` terlihat di tab `Kelas Tahun Ajaran`
- kolom `Siswa` menyediakan link `Atur siswa` langsung ke halaman penempatan
- admin dapat memindahkan siswa dari kelas lain ke kelas tahun ajaran target
- data current siswa dan histori `student_classroom_assignments` tersinkron saat penempatan
- admin dapat mengeluarkan siswa dari kelas aktif dan histori penempatan tetap ditutup

## Academic Curriculum to Student Schedule Validation - 2026-04-28

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Academic/AcademicModuleTest.php
rtk test php artisan test tests/Feature/Students/StudentManagementTest.php
rtk test php artisan test
rtk proxy php artisan route:list --name=students.schedule
rtk proxy php artisan route:list --name=academic.subjects
rtk proxy php artisan migrate:fresh --seed
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Academic/AcademicModuleTest.php`: `12 passed`, `121 assertions`
- `tests/Feature/Students/StudentManagementTest.php`: `7 passed`, `28 assertions`
- full suite `php artisan test`: `196 passed`, `1283 assertions`
- `php artisan route:list --name=students.schedule`: route `students.schedule.portal` dan `students.schedule.show` terdaftar
- `php artisan route:list --name=academic.subjects`: route `academic.subjects.index` terdaftar
- `php artisan migrate:fresh --seed`: lulus di PostgreSQL development database

Validated coverage:

- migrasi akademik baru membuat struktur kurikulum, term, periode akademik, subject offering, ruang, slot waktu, teaching assignment, guru pengajar, wali kelas, dan schedule entry
- seeder akademik membuat ulang data kurikulum/periode/penawaran mapel/assignment guru/jadwal sehingga environment fresh seed langsung memiliki contoh flow PRD
- halaman `Akademik > Mata Pelajaran` dapat dibuka dan menampilkan tab penawaran mapel
- jadwal siswa membaca flow baru dari penempatan kelas aktif siswa ke `schedule_entries`, mapel, dan guru pengajar
- route jadwal siswa portal dan admin terdaftar tanpa bergantung pada komponen Blade yang tidak tersedia

## Academic PRD v2 Completion Validation - 2026-04-28

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Academic/AcademicPrdFlowTest.php
rtk test php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Academic/AcademicScheduleManagementTest.php tests/Feature/Academic/ClassroomStudentAssignmentTest.php tests/Feature/Students/StudentManagementTest.php
rtk test php artisan test
rtk proxy php artisan migrate:fresh --seed
rtk proxy php artisan route:list --path=academic
rtk proxy php artisan route:list --path=api/v1/students
rtk proxy php artisan route:list --path=api/v1/teachers
rtk proxy php artisan route:list --path=api/v1/classes
rtk proxy php artisan route:list --path=api/v1/class-promotions
```

Latest result:

- `./vendor/bin/pint`: selesai dan merapikan file PHP yang berubah
- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Academic/AcademicPrdFlowTest.php`: `4 passed`, `20 assertions`
- targeted academic/student suite: `27 passed`, `194 assertions`
- full suite `php artisan test`: `200 passed`, `1303 assertions`
- `php artisan migrate:fresh --seed`: lulus di PostgreSQL development database
- route list akademik dan API jadwal/promosi terdaftar

Validated coverage:

- constraint database PRD untuk tahun ajaran, periode aktif, penawaran mapel, wali kelas, penempatan siswa, guru lead, kelas/ruang/slot jadwal, dan bentrok guru lead
- penggantian wali kelas dan guru pengampu berjalan append-only agar histori tetap tersimpan
- jadwal legacy `academic_schedules` tersinkron ke `schedule_entries`
- API jadwal siswa, guru, kelas, dan API promosi kelas tersedia melalui route protected
- halaman Tahun Ajaran, Penugasan Guru, Detail Kelas, Promosi Kelas, Jadwal Siswa, dan Jadwal Guru dapat dibuka oleh admin sesuai izin
- promosi kelas dapat dipreview sebelum commit dan commit dibuat idempotent terhadap enrollment sebelumnya
- seeder fresh membuat data akademik yang cukup untuk mengecek flow kurikulum sampai siswa melihat jadwal

## Academic Year Global Record Correction - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Academic/AcademicPrdFlowTest.php tests/Feature/Settings/MasterDataManagementTest.php
rtk proxy php artisan migrate
rtk proxy php artisan migrate:fresh --seed
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- academic year and master-data targeted suite: `20 passed`, `98 assertions`
- `php artisan migrate`: migration `2026_04_29_090000_allow_multiple_active_academic_years` dan `2026_04_29_100000_merge_duplicate_academic_year_records` lulus
- `php artisan migrate:fresh --seed`: lulus di PostgreSQL development database
- full suite `php artisan test`: `202 passed`, `1326 assertions`

Validated coverage:

- tahun ajaran hanya satu record global per nama, misalnya `2026/2027` tidak boleh diduplikasi per instansi
- tahun ajaran aktif boleh lebih dari satu untuk kebutuhan tahun berjalan dan persiapan tahun depan
- halaman `Akademik > Tahun Ajaran` menampilkan semua record secara default, bukan langsung terkunci ke satu instansi
- filter instansi tetap tersedia untuk melihat periode operasional pada konteks instansi tertentu
- status tahun ajaran di master data sistem tidak lagi menonaktifkan tahun ajaran aktif lain
- periode dasar tahun ajaran hanya `Ganjil` dan `Genap`
- periode akademik aktif tetap tunggal per instansi agar periode operasional saat ini tetap jelas

## Lesson Time Configuration Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Academic/AcademicScheduleManagementTest.php
rtk test php artisan test tests/Feature/Academic/AcademicPrdFlowTest.php
rtk test php artisan test tests/Feature/Academic/AcademicModuleTest.php
rtk proxy php artisan migrate:fresh --seed
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- schedule targeted suite: `5 passed`, `34 assertions`
- PRD flow suite: `6 passed`, `44 assertions`
- academic module suite: `12 passed`, `122 assertions`
- `php artisan migrate:fresh --seed`: lulus di PostgreSQL development database
- full suite `php artisan test`: `202 passed`, `1331 assertions`

Validated coverage:

- konfigurasi jam pelajaran per instansi menyimpan jam mulai pelajaran, durasi 1 JP, maksimal JP harian, dan dua rentang jam istirahat
- form jadwal memakai `Mulai JP Ke` dan `Jumlah JP Pertemuan` untuk menghitung jam mulai dan selesai
- contoh 08:00, durasi 30 menit, dan 2 JP menghasilkan jadwal 08:00-09:00
- contoh 08:00, durasi 30 menit, 3 JP, dan istirahat 09:00-09:15 menghasilkan jadwal 08:00-09:45
- perhitungan jam jadwal melewati rentang istirahat tanpa menghitung istirahat sebagai menit belajar
- jadwal menyimpan `start_slot_number` dan `jp_count`, sehingga mapel yang sama bisa 2 JP di satu hari dan 3 JP di hari lain
- seeder fresh membuat jadwal contoh berbasis slot JP eksplisit

## Database Error Handling Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Foundation/DatabaseErrorHandlingTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- database error handling targeted suite: `2 passed`, `13 assertions`
- full suite `php artisan test`: `204 passed`, `1344 assertions`

Validated coverage:

- error database pada request web dirender sebagai halaman sistem dengan status `503`
- error database pada request API/JSON mengembalikan pesan JSON generik dengan status `503`
- respons pengguna tidak menampilkan `SQLSTATE`, query SQL, nilai binding, credential, atau detail teknis lain
- handler mencakup `QueryException`, `PDOException`, dan `LostConnectionException`

## Request Response Hardening Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Api/AuthApiTest.php tests/Feature/Api/AcademicScheduleAccessTest.php tests/Feature/Academic/AcademicPrdFlowTest.php
rtk test php artisan test tests/Feature/Academic/AcademicModuleTest.php tests/Feature/Academic/ClassroomManagementTest.php tests/Feature/Academic/ClassroomStudentAssignmentTest.php tests/Feature/Settings/FoundationProfileSettingsTest.php tests/Feature/Settings/InstitutionProfileSettingsTest.php tests/Feature/Ppdb/PpdbWebSettingsTest.php tests/Feature/Foundation/DatabaseErrorHandlingTest.php
rtk test php artisan test tests/Feature/Security/InstitutionScopeAccessTest.php
rtk test php artisan test tests/Feature/Students/StudentManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Staff/StaffManagementTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- API auth, API schedule access, dan PRD flow targeted suite setelah FormRequest/API error hardening: `17 passed`, `97 assertions`
- academic/settings/PPDB/error related suite: `33 passed`, `310 assertions`
- institution scope targeted suite: `2 passed`, `18 assertions`
- students/teachers/staff/PPDB targeted suite: `41 passed`, `412 assertions`
- full suite `php artisan test`: `211 passed`, `1382 assertions`

Validated coverage:

- API auth memakai envelope `data` untuk payload sukses dan `message` untuk response status
- validation error API memakai envelope `message` + `errors` dengan pesan aman `Validasi gagal.`
- API not found untuk route/model binding mengembalikan pesan aman `Data atau endpoint tidak ditemukan.`
- API jadwal siswa bisa dibuka oleh siswa pemilik data sendiri tanpa permission admin
- staf hanya bisa membuka jadwal siswa pada instansi profilnya sendiri
- akses jadwal siswa lintas instansi ditolak pada API dan web route
- endpoint API akademik memakai FormRequest untuk validasi query/body dan authorization route model
- decision promosi kelas yang tidak dikenal ditolak dengan validation error
- user role staf hanya melihat record siswa, guru, staf, dan PPDB pada instansi profilnya sendiri
- filter instansi yang dimanipulasi oleh user non-platform tetap dipaksa ke instansi profil user
- route edit siswa, guru, dan staf menolak record lintas instansi walaupun user diberi permission update
- route API jadwal siswa tidak lagi bergantung pada permission global `students.view` untuk akses self-service siswa
- halaman public profile/PPDB preview memakai default read-only, bukan membuat record pengaturan saat GET/render
- halaman detail kelas dan penempatan siswa tetap lolos untuk admin setelah scope record diterapkan

## Query Performance Validation - 2026-04-29

Targeted commands:

```bash
rtk test php artisan test tests/Feature/Students/StudentManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Staff/StaffManagementTest.php tests/Feature/Security/InstitutionScopeAccessTest.php
rtk test php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk test php artisan test tests/Feature/Academic/AcademicScheduleManagementTest.php tests/Feature/Academic/AcademicPrdFlowTest.php tests/Feature/Academic/AcademicModuleTest.php
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test
```

Latest result:

- students/teachers/staff/security scope targeted suite: `24 passed`, `97 assertions`
- PPDB targeted suite: `19 passed`, `224 assertions`
- academic schedule/PRD/module targeted suite: `24 passed`, `201 assertions`
- `./vendor/bin/pint --test`: lulus
- full suite `php artisan test`: `211 passed`, `1382 assertions`

Validated coverage:

- list repository tidak lagi eager-load relasi detail yang tidak dipakai tabel utama
- statistik jadwal dan mata pelajaran memakai aggregate SQL, bukan `get()` semua row untuk dihitung di memory
- migration index performa berhasil masuk dalam siklus test database
- filter instansi dan route edit lintas instansi tetap aman setelah optimasi query

## Security Headers Validation - 2026-04-26

Targeted command:

```bash
rtk php artisan test tests/Feature/Security/SecurityHeadersTest.php
```

Latest result:

- `tests/Feature/Security/SecurityHeadersTest.php`: `2 passed`, `13 assertions`

Validated coverage:

- response web memiliki `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, dan `Permissions-Policy`
- `Strict-Transport-Security` hanya muncul untuk request HTTPS

## Production Security Hardening Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Settings/MasterDataManagementTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php tests/Feature/Students/StudentManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Staff/StaffManagementTest.php tests/Feature/Security/SecurityHeadersTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- master data/PPDB/students/teachers/staff/security headers targeted suite: `62 passed`, `394 assertions`
- full suite `php artisan test`: `216 passed`, `1406 assertions`

Validated coverage:

- status publik PPDB membutuhkan kode akses selain nomor pendaftaran
- access key salah tidak menampilkan nama pendaftar, invoice, timeline, atau token akses
- token invoice PPDB tidak dirender ulang pada halaman status publik
- upload foto siswa, guru, dan staf menolak file `.jpg` dengan MIME `application/x-php`
- preview Livewire untuk upload yang tidak bisa dipratinjau tidak membuat halaman crash
- raw SQL untuk referensi JSON PPDB di master data dikunci dengan allowlist kolom internal
- CSP dikirim ketika `cendekia.security.content_security_policy` dikonfigurasi

## Mobile Card Login and PPDB File Security Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk proxy php artisan route:list --name=ppdb.applicants.files.show
rtk test php artisan test tests/Feature/Api/AuthApiTest.php tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- route `ppdb.applicants.files.show`: terdaftar sebagai `GET|HEAD ppdb/data-pendaftar/{registration}/files/{field}`
- API auth dan PPDB targeted suite: `34 passed`, `309 assertions`
- full suite `php artisan test`: `223 passed`, `1451 assertions`

Validated coverage:

- siswa dapat login mobile melalui nomor kartu dan PIN
- guru dapat login mobile melalui nomor kartu dan PIN
- role mismatch, PIN salah, profile tidak aktif, atau user tidak aktif ditolak dengan response aman
- throttle login kartu memakai kombinasi `card_number` dan IP, sehingga satu nomor kartu yang diserang tidak memblokir nomor kartu lain pada IP yang sama
- perubahan PIN kartu mencabut access token dan refresh token lama, menolak PIN lama, dan menerima PIN baru
- upload dokumen PPDB baru tersimpan pada disk `CENDEKIA_PPDB_UPLOAD_DISK` default `minio`
- detail admin PPDB menampilkan link file melalui route protected, bukan URL `/storage/...` langsung
- route file PPDB membutuhkan login, permission PPDB, dan scope record instansi sebelum file dikirim

## MinIO Document Storage Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- `tests/Feature/Ppdb/PpdbRegistrationTest.php`: `22 passed`, `246 assertions`
- full suite `php artisan test`: `224 passed`, `1455 assertions`

Validated coverage:

- `CENDEKIA_DOCUMENT_DISK` default mengarah ke `minio`
- `CENDEKIA_PPDB_UPLOAD_DISK` default mengarah ke `minio`
- upload dokumen PPDB menyimpan metadata visibility `private`
- dokumen PPDB tersimpan pada struktur `documents/ppdb/{kode-instansi}/{tahun-ajaran}/{nomor-pendaftaran}/{field}`
- file PPDB tetap diakses melalui route admin terproteksi, bukan URL storage publik

## Audit Log Export and Retention Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk proxy php artisan route:list --name=audit-logs
rtk proxy php artisan list audit-logs
rtk proxy php artisan migrate --force
rtk test php artisan test tests/Feature/AuditLogs/AuditLogManagementTest.php tests/Feature/Auth/AuthenticationTest.php tests/Feature/Auth/PasswordResetTest.php
rtk test php artisan test tests/Feature/Api/AuthApiTest.php
rtk test php artisan test
rtk proxy php artisan audit-logs:archive-prune --dry-run
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- route `audit-logs.index` dan `audit-logs.export`: terdaftar
- command `audit-logs:archive-prune`: terdaftar
- migration audit metadata dan archive table: lulus di PostgreSQL development database
- audit/auth/password targeted suite: `13 passed`, `68 assertions`
- API auth targeted suite: `13 passed`, `67 assertions`
- full suite `php artisan test`: `226 passed`, `1470 assertions`
- retention dry-run: `0 audit log akan diarsipkan dengan retention 365 hari.`

Validated coverage:

- admin dengan permission `audit-logs.view` dapat membuka halaman audit log
- admin dapat download CSV audit log sesuai filter kategori aktif
- command retention mengarsipkan audit log lama ke disk `minio`, mencatat metadata ke `audit_log_archives`, lalu menghapus record lama dari DB
- audit log baru yang belum melewati retention tetap berada di DB
- arsip CSV berisi event lama yang dipindahkan
- route export dan command retention tetap terlindungi oleh permission/console access, bukan endpoint publik

## Excel Bulk Import/Export Validation - 2026-04-29

Targeted commands:

```bash
rtk proxy ./vendor/bin/pint --test
rtk test php artisan test tests/Feature/BulkExcel/BulkExcelImportExportTest.php
rtk test php artisan test tests/Feature/Students/StudentManagementTest.php tests/Feature/Teachers/TeacherManagementTest.php tests/Feature/Academic/ClassroomManagementTest.php tests/Feature/BulkExcel/BulkExcelImportExportTest.php
rtk test php artisan test
```

Latest result:

- `./vendor/bin/pint --test`: lulus
- Excel import/export suite: `3 passed`, `88 assertions`
- targeted siswa/guru/kelas/Excel suite: `22 passed`, `172 assertions`
- full suite `php artisan test`: `229 passed`, `1558 assertions`

Validated coverage:

- siswa dapat download template `.xlsx`, export `.xlsx`, dan import Excel dengan relasi instansi, tahun ajaran, kelas, kartu, serta PIN
- guru dapat download template `.xlsx`, export `.xlsx`, dan import Excel dengan relasi instansi, jenis guru, kartu, serta PIN
- kelas dapat download/export/import Excel untuk master kelas dan kelas tahun ajaran
- template import Excel memiliki sheet `Referensi` dan data validation dropdown pada kolom master data seperti instansi, tingkat, jurusan, tahun ajaran, kelas, jenis guru, gender, dan status
- import memakai kode operasional yang stabil dan tetap melewati permission serta scope instansi backend
