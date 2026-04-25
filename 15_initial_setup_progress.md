# 15 — Initial Setup Progress

> **Phase:** Core foundation setup
> **Status:** In progress
> **Last Updated:** 2026-04-23

---

## Ringkasan

Dokumen ini mencatat apa saja yang sudah dikerjakan pada tahap awal setup project `Cendekia` agar progres pembangunan core dapat dilacak dengan jelas.

---

## Yang Sudah Selesai

### 1. Project Bootstrap
- Root folder `cendekia` sudah menjadi root project Laravel
- Laravel berhasil discaffold dan dependency PHP sudah terpasang
- Node dependencies sudah terpasang
- Asset frontend baseline sudah berhasil dibuild dengan Vite

### 2. Auth Foundation
- Breeze stack berbasis `Livewire` sudah terpasang
- Halaman auth dasar tersedia:
  - login
  - forgot password
  - profile
- Rate limiting login bawaan Breeze tersedia
- public registration sudah ditutup
- login sekarang menyimpan metadata `last_login_at` dan `last_login_ip`
- user dengan `must_change_password = true` sekarang mendapat pengingat keamanan, bukan redirect paksa
- forgot password web sekarang langsung membuat password sementara acak, menyimpan hash baru ke DB, dan menandai user agar mengganti password setelah login
- reset password sementara sekarang mem-publish pesan email ke RabbitMQ, lalu dikonsumsi oleh worker email khusus untuk mengirim email SMTP
- flow reset password berbasis token/link tidak lagi dipakai pada baseline aktif
- API auth foundation sekarang aktif:
  - `POST /api/v1/auth/login`
  - `POST /api/v1/auth/refresh`
  - `GET /api/v1/auth/me`
  - `POST /api/v1/auth/logout`
- access token memakai `Sanctum`
- refresh token memakai tabel custom `api_refresh_tokens`
- refresh token rotation aktif saat endpoint refresh dipanggil
- response auth API sekarang sudah distandarkan ke Bahasa Indonesia

### 3. Core Packages
- `livewire/livewire`
- `livewire/volt`
- `laravel/breeze`
- `spatie/laravel-permission`
- `predis/predis`
- `php-amqplib/php-amqplib`

### 4. RBAC Baseline
- Config dan migration `Spatie Permission` sudah dipublish
- Seeder role dan permission dasar sudah ditambahkan
- Seeder admin awal sudah ditambahkan
- registry role & permission sekarang dipusatkan agar konsisten
- role `admin` dan `super_admin` otomatis selalu mendapat semua permission yang terdaftar

### 5. User Core Baseline
- User model sudah diarahkan ke baseline core:
  - UUID primary key
  - status user
  - must change password flag
  - last login metadata
  - soft delete
  - role support
- Middleware pengecekan user aktif sudah ditambahkan

### 6. Environment Direction
- `.env.example` sudah diarahkan untuk target lokal:
  - PostgreSQL
  - Redis
  - Mailpit
- konfigurasi disk upload sekarang sudah disiapkan untuk `Cloudflare R2`
- `.env` aktif sudah dipindahkan ke PostgreSQL + Redis + SMTP lokal
- `.env.example` sekarang juga menyesuaikan baseline Redis `predis` agar sejalan dengan package yang terpasang
- konfigurasi RabbitMQ lokal sekarang disiapkan untuk broker email password sementara
- timezone aplikasi sudah diarahkan untuk membaca `APP_TIMEZONE`
- migration PostgreSQL lokal sudah berhasil dijalankan
- seeder role, permission, dan admin sudah berhasil dijalankan
- Redis lokal aktif dan dapat dipakai oleh aplikasi
- RabbitMQ lokal sekarang bisa dipakai sebagai broker email password sementara
- `composer dev` sekarang juga menjalankan consumer `rabbitmq:consume-emails` untuk local flow

### 7. Project Skill Stack
- Repo sekarang punya project-scoped skills di `.codex/skills`
- Skill lokal yang sudah disiapkan:
  - `cendekia-laravel-core`
  - `cendekia-admin-ui`
- Skill external pendukung yang sudah dipasang ke repo:
  - `planner`
  - `code-reviewer`
  - `test-driven-development`

### 8. Project Identity & Start Charter
- `README.md` sudah tidak lagi memakai template default Laravel
- project charter awal sudah dibuat untuk mengunci cara memulai project
- metadata dasar `composer.json` sudah diarahkan ke identitas project `Cendekia`

### 9. Admin Core Baseline
- halaman `Manajemen Pengguna` awal sudah tersedia
- admin dan super admin sekarang sudah bisa:
  - melihat daftar user
  - menambah user baru
  - mengubah user
  - mengatur role
  - mengatur status akun
- navigasi admin sekarang sudah menampilkan menu `Pengguna`, `Role`, dan `Permission` berdasarkan permission

### 10. Access Control Management
- halaman `Manajemen Role` sudah tersedia
- halaman `Katalog Permission` sudah tersedia
- pagination default dan options sekarang dipusatkan di config project
- query list reusable sekarang memakai `PaginatedResult`
- query single record reusable sekarang memakai `SingleResult`
- repository management awal yang sudah aktif:
  - `UserRepository`
  - `RoleRepository`
  - `PermissionRepository`
- seluruh halaman management fase 1 sudah punya baseline search/filter/paging:
  - users: search, role filter, status filter, per-page
  - staff: search, instansi filter, jenis staff filter, status filter, per-page
  - roles: search, per-page, assign permission
  - permissions: search, group filter, per-page

### 11. Context Acceleration
- file [AGENT_START_HERE.md](AGENT_START_HERE.md) sudah ditambahkan sebagai entry point context untuk agent atau sesi berbeda

### 12. Modular Admin Shell
- dashboard shell sekarang sudah diganti ke layout admin yang lebih siap dipakai
- sidebar sekarang menampilkan modul utama sesuai peta produk:
  - dashboard
  - anggota
  - akademik
  - keuangan
  - kartu
  - kesiswaan
  - administrasi
  - sistem
- setiap modul memakai ikon di atas dan label di bawah
- tombol modul sidebar sekarang dibuat lebih kompak dan cenderung kotak agar ritme visual lebih rapi
- fitur di dalam modul baru muncul ketika modul dibuka
- source of truth navigasi modul sekarang dipusatkan di `AdminNavigation`
- management `users`, `roles`, `permissions`, dan `audit log` saat ini dikelompokkan ke modul `Sistem`
- breadcrumb admin sekarang sudah tersedia di header halaman sebagai baseline orientasi navigasi

### 13. User Identity Foundation
- `users` sekarang memakai relasi polymorph `profileable`
- identity domain yang sudah disiapkan:
  - `staff_profiles`
  - `teachers`
  - `students`
  - `parent_profiles`
- sinkronisasi identity awal sekarang diturunkan dari role user
- admin hasil seeder sekarang otomatis memiliki profil staf

### 14. Audit Trail Foundation
- event aktivitas internal sekarang dipisahkan dari audit log persisten
- event runtime memakai `ActivityOccurred`
- persist audit log memakai listener + service terpisah
- tabel `audit_logs` sekarang sudah tersedia
- halaman `Audit Log` sekarang sudah tersedia di modul `Sistem`
- payload audit log disanitasi:
  - file upload tidak disimpan
  - binary atau base64 tidak disimpan
  - string panjang dipotong agar log tidak bengkak

### 15. Staff Master Data Foundation
- halaman `Data Staf` sekarang sudah tersedia di modul `Anggota`
- halaman `Tambah Staf` dan `Edit Staf` sekarang dipisah dari halaman daftar
- screenshot field staf awal sudah diturunkan ke schema dan form phase 1
- seeder lokal sekarang juga membuat data dummy staf agar modul `Staf` langsung bisa dites setelah `migrate:fresh --seed`
- seeded admin sekarang dipastikan terhubung ke profil staf yang lebih lengkap, bukan hanya profil minimal
- master data staf yang sekarang aktif:
  - `staff_institutions`
  - `rank_groups`
  - `education_levels`
  - `staff_types`
- field staf yang sudah ditangani:
  - foto
  - instansi
  - NIK
  - nama lengkap
  - tanggal mulai tugas
  - tempat/tanggal lahir
  - jenis kelamin
  - alamat
  - email
  - NUPTK
  - no HP
  - no induk
  - pangkat/golongan
  - jabatan struktural
  - jabatan fungsional
  - pendidikan
  - jenis staff
  - nomor kartu
  - UID kartu

### 16. Teacher Master Data Foundation
- halaman `Data Guru` sekarang sudah tersedia di modul `Anggota`
- halaman `Tambah Guru` dan `Edit Guru` sekarang dipisah dari halaman daftar
- screenshot field guru awal sudah diturunkan ke schema dan form phase 1
- seeder lokal sekarang juga membuat data dummy guru agar modul `Guru` langsung bisa dites setelah `migrate:fresh --seed`
- master data guru yang sekarang aktif:
  - `teacher_types`
- field guru yang sudah ditangani:
  - foto
  - instansi
  - NIK
  - nama lengkap
  - tanggal mulai tugas
  - tempat/tanggal lahir
  - jenis kelamin
  - alamat
  - email
  - NUPTK
  - no HP
  - no induk
  - pangkat/golongan
  - jabatan struktural
  - jabatan fungsional
  - pendidikan
  - jenis guru
  - nomor kartu
  - UID kartu

### 17. UI Interaction Rule
- form admin sekarang mulai mengikuti rule interaktif:
  - tombol submit menampilkan loading state
  - double submit dicegah dengan disable saat request berjalan
  - feedback sukses tampil via success alert
  - feedback error bisa tampil via error alert dan inline validation
- aksi destruktif atau konfirmasi modal sekarang juga mengikuti rule yang sama:
  - tombol hapus/konfirmasi ikut disable saat request
  - loading text tetap terbaca jelas
  - overlay dipakai jika area aksi cukup penting untuk diblok saat proses berjalan
- submit form utama sekarang memakai loading overlay terpusat di area form
- submit form `wire:submit` sekarang juga mengaktifkan global UI lock di level layout agar user tidak berpindah aksi saat data sedang diproses
- list/table reactive sekarang mulai memakai skeleton loading saat search, filter, paging, atau refresh data
- baseline reusable awal untuk ini sekarang dipakai oleh:
  - form users
  - form roles
  - form staff
  - daftar staff
  - katalog permissions
  - audit logs
  - profile update
  - update password
  - delete account confirmation
  - auth forms pada layout guest dan form admin pada layout utama

### 18. R2 Media Storage
- upload foto staf sekarang tidak lagi hardcode ke disk `public`
- disk upload media dipusatkan di `config('cendekia.storage.media_disk')`
- environment aktif sekarang mengarahkan media upload ke `r2`
- disk `r2` sekarang tersedia di `config/filesystems.php`
- `.env.example` sekarang sudah memuat baseline variable `R2_*`

### 19. PPDB Web Settings Foundation
- modul `PPDB` di bawah `Anggota` sekarang sudah aktif sebagai submenu bertingkat:
  - `Pengaturan Web`
  - `Data Pendaftar`
  - `Pembayaran PPDB`
- halaman `Pengaturan Web` PPDB sekarang sudah tersedia
- route preview publik PPDB sekarang aktif pada `/ppdb-site/{institution:code}`
- breadcrumb admin untuk route PPDB sekarang sudah aktif
- navigasi overlay modul `Anggota` sekarang mendukung item feature yang punya dropdown child
- settings website PPDB sekarang disimpan per instansi pada tabel `ppdb_web_settings`
- analytics kunjungan landing page PPDB sekarang disimpan pada tabel `ppdb_page_visits`
- default settings PPDB sekarang dibuat otomatis saat halaman dibuka pertama kali
- `Pengaturan Web` sekarang sudah diselaraskan ke keputusan konsep PPDB per instansi untuk tab:
  - `Profil`
  - `Beranda`
  - `Jadwal`
  - `Status Kustom`
  - `Formulir Standar`
  - `Formulir Kustom`
  - `Program Khusus`
  - `Persyaratan`
  - `Informasi`
  - `Daftar Ulang`
- panel utilitas `Analitik` sekarang aktif dengan:
  - ringkasan pengunjung harian
  - ringkasan pengunjung bulanan
  - tren total vs unik per hari
- baseline `Profil` sekarang menyimpan konfigurasi per instansi untuk:
  - judul web
  - logo
  - identitas lembaga
  - kontak lembaga dan PIC
  - status PPDB
  - tahun ajaran
  - urutan PPDB
  - URL website
- baseline `Beranda` sekarang mendukung CRUD alur pendaftaran per instansi dengan:
  - urutan otomatis
  - ilustrasi `upload gambar` atau `URL lottie`
  - switch `tampilkan`
  - aksi `edit` dan `hapus`
- form `create/update` item pada tab `Pengaturan Web` yang berbasis daftar sekarang dibuka sebagai popup modal, bukan panel inline tetap
- `Pengaturan Web` sekarang juga mulai memakai primitive admin yang sama dengan list `Siswa/Guru/Staf` untuk:
  - tombol aksi utama
  - tombol aksi baris `Edit/Hapus`
  - badge status
  - switch/toggle
  - loading state pada modal dan surface kerja
- baseline `Jadwal` sekarang mendukung konfigurasi per instansi untuk:
  - gelombang
  - tanggal mulai dan selesai
  - tipe kuota `global` atau `per jalur penerimaan`
  - biaya untuk semua jurusan atau biaya per jurusan
  - jenis tagihan
  - posisi status pembayaran
  - biaya pendaftaran
  - harga coret
  - minimum pembayaran
  - keterangan
  - status publikasi
- baseline `Status Kustom` sekarang mendukung tambah, edit, hapus, toggle aktif, dan sisip urutan yang menggeser status lain
- baseline `Formulir Standar` sekarang tetap menjadi source of truth field baku pendaftaran PPDB per instansi
- baseline `Formulir Kustom` sekarang mendukung field tambahan per instansi, termasuk tipe `Pilihan`, dan field aktif ikut tampil di form publik
- baseline `Program Khusus` sekarang mengelola master per instansi untuk:
  - jalur penerimaan
  - sistem pendidikan
  - jenis tagihan
- baseline `Persyaratan` dan `Informasi` sekarang memakai editor konten fleksibel berbasis blok:
  - blok teks
  - blok gambar
  - urutan blok tersimpan dan dirender ulang di website publik
- baseline `Daftar Ulang` sekarang memakai referensi master:
  - `Jurusan`
  - `Jenis Tagihan`
  - serta nominal tagihan dan catatan per baris
- halaman publik PPDB sekarang menampilkan:
  - hero dan identitas instansi
  - alur pendaftaran
  - jadwal & biaya gelombang
  - konten persyaratan berbasis blok
  - konten informasi berbasis blok
  - daftar siswa aktif tahun ajaran terkait
- adapter `league/flysystem-aws-s3-v3` sudah terpasang di project
- probe object storage `put -> exists -> delete` ke bucket R2 sudah berhasil
- `R2_URL` masih perlu diisi agar preview URL file publik tidak hanya menghasilkan path relatif
- mulai 2026-04-22, penyelarasan konsep PPDB dipindahkan dulu ke dokumentasi sebelum implementasi lanjutan diteruskan
- source diskusi konsep PPDB yang lebih baru sekarang dicatat di `20_ppdb_concept_blueprint.md`
- baseline code PPDB aktif sekarang sudah mengikuti keputusan konsep `Pengaturan Web` yang sudah dikunci di dokumentasi
- pondasi `pendaftaran PPDB` publik sekarang sudah mulai aktif:
  - route form publik per instansi sekarang tersedia pada `/ppdb-site/{institution:code}/pendaftaran`
  - submit pendaftaran publik sekarang membentuk record pada tabel `ppdb_registrations`
  - struktur form publik sekarang dibaca dari setting instansi:
    - field inti pendaftar
    - field `Formulir Standar` yang ditampilkan
    - field `Formulir Kustom` yang ditampilkan
  - hasil submit sekarang disimpan bersama snapshot schema form agar perubahan setting berikutnya tidak menghapus konteks data lama
- halaman admin `Data Pendaftar` sekarang tidak lagi placeholder:
  - menampilkan daftar submit pendaftaran
  - mendukung filter instansi dan tahun ajaran
  - mendukung filter status pendaftaran
  - menampilkan detail isi form yang sudah dikirim
  - mendukung update status workflow pendaftar:
    - `Baru`
    - `Perlu Dilengkapi`
    - `Diverifikasi`
    - `Diterima`
    - `Ditolak`
    - `Mundur`
  - menyimpan catatan internal, waktu review, dan reviewer admin
  - menyimpan snapshot pembayaran dari setting gelombang/biaya PPDB saat submit:
    - gelombang
    - jenis biaya
    - nominal
    - minimum pembayaran
    - status pembayaran
  - mendukung update status pembayaran (`Belum Dibayar`, `Dibayar Sebagian`, `Lunas`, `Gratis`)
  - mendukung konversi pendaftar menjadi siswa aktif setelah status dan pembayaran lolos
  - konversi otomatis membentuk data `students` + `member_cards`
- halaman publik website PPDB sekarang sudah punya jalur CTA ke form pendaftaran sesuai instansi aktif
- halaman publik form pendaftaran sekarang menampilkan ringkasan biaya dari setting PPDB aktif
- menu `Pembayaran PPDB` sekarang aktif menampilkan ringkasan payment status pendaftar terbaru

### 20. Lotus Reference & Anggota Completion Direction
- referensi video/WebP dan dokumen Lotus/Skoola dari `/Users/User/Desktop/lotus` sudah diringkas di `21_lotus_reference_audit.md`
- roadmap aktif penyelesaian `Anggota` sampai siap mendukung PPDB dicatat di `22_anggota_ppdb_completion_plan.md`
- fokus kerja aktif dikunci ke urutan:
  - Siswa/Guru/Staf
  - PPDB Pengaturan Web
  - website publik PPDB
  - formulir pendaftaran publik
  - Data Pendaftar admin
- targeted gate Anggota + PPDB terakhir lulus `35 passed`, `234 assertions`

---

## Yang Belum Selesai

### Foundation lanjutan
- finalisasi penggunaan Mailpit lokal
- finalisasi testing database strategy terpisah dari database development
- scheduler atau cleanup policy untuk token dan background jobs

### Security baseline lanjutan
- account status enforcement yang lebih lengkap
- optional email verification strategy

### Admin core
- pengayaan dashboard per role setelah modul bisnis mulai dibangun

### Anggota dan PPDB lanjutan
- pembayaran PPDB sudah masuk baseline operasional sederhana (snapshot biaya + update status), tetapi belum finance-grade penuh
- daftar ulang/konversi pendaftar menjadi siswa aktif sudah mulai aktif dari `Data Pendaftar` (masih bisa diperkaya untuk workflow lanjutan)
- alumni dan pengkinian data belum masuk scope selesai fase ini

### Project workflow
- inisialisasi git repository
- tambahkan CI dasar
- tambahkan static analysis

---

## Catatan Teknis

- Saat ini project sudah bisa berjalan dengan baseline Laravel + Livewire auth scaffold.
- Database lokal hasil scaffold awal sempat memakai SQLite sementara agar proses bootstrap bisa tervalidasi.
- Environment lokal aktif sekarang sudah diarahkan ke PostgreSQL dan Redis.
- Admin awal tetap berasal dari seeder project.
- Admin hasil seeder saat ini:
  - email: `admin@cendekia.local`
  - name: `Cendekia Admin`
  - `must_change_password`: `true`
- flag `must_change_password` sekarang dipakai sebagai indikator password sementara, bukan pemblokir navigasi
- user management baseline saat ini difokuskan untuk role `admin` dan `super_admin`
- phase 1 untuk `signin + expired token + refresh token + users + roles + permissions` sudah selesai di level fondasi
- phase 1 untuk shell admin modular + audit log baseline juga sudah selesai di level fondasi
- phase 1 untuk staff master data awal dan UI interactive submit baseline juga sudah aktif
- role `admin` dan `super_admin` tetap menerima seluruh permission dari registry melalui seeder
- paging reusable saat ini diposisikan sebagai standard default untuk query list antar modul
- events dipakai sebagai sinyal internal, sedangkan histori admin dibaca dari `audit_logs`

---

## Next Step yang Disarankan

1. Siapkan Mailpit jika email flow ingin dites end-to-end
2. Tambahkan CI dasar dan static analysis
3. Finalkan redirect root `/` agar tidak lagi menampilkan halaman welcome Laravel
4. Pilih modul fitur pertama setelah core access control dianggap stabil

### 28. Administration Module Foundation
- modul `Administrasi` di sidebar sekarang aktif, bukan placeholder
- halaman awal yang tersedia:
  - Tagihan
    - Data Tagihan
    - Buat/Import Tagihan
    - Laporan Pembayaran
    - Rekap Pembayaran
    - Tunggakan
  - Inventaris
  - Pengumuman
  - Donasi
  - Whatsapp
  - Buku Tamu
- tabel domain Administrasi sudah tersedia:
  - `administration_invoices`
  - `inventory_categories`
  - `inventory_items`
  - `inventory_movements`
  - `announcement_templates`
  - `announcements`
  - `donation_programs`
  - `whatsapp_messages`
  - `guest_books`
- permission Administrasi sudah ditambahkan ke registry RBAC
- `AdministrationService` menjadi service awal untuk create/update domain Administrasi
- `AdministrationModuleSeeder` memberi baseline kategori inventaris, contoh tagihan, pengumuman, donasi, pesan, dan buku tamu
- blueprint implementasi aktif ada di `24_administrasi_module_blueprint.md`
- halaman `Tagihan` sekarang punya filter cepat, rekap nominal terkumpul/sisa, dan form catat pembayaran cepat
- menu `Tagihan` sudah dipecah menjadi Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- `Buat/Import Tagihan` sudah mendukung input CSV, preview validasi per baris, dan import massal baris valid
- subhalaman Tagihan sudah memiliki Livewire component, route, breadcrumb, dan submenu sidebar masing-masing
- breadcrumb admin khusus untuk semua halaman Administrasi sudah tersedia

