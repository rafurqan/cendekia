# 15 — Initial Setup Progress

> **Phase:** Core foundation setup
> **Status:** In progress
> **Last Updated:** 2026-05-04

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
  - urutan yang bisa diatur
  - ilustrasi `upload gambar` atau `URL lottie`
  - switch status aktif/nonaktif
  - aksi `edit` dan `hapus`
- form `create/update` item pada tab `Pengaturan Web` yang berbasis daftar sekarang dibuka sebagai popup modal, bukan panel inline tetap
- `Pengaturan Web` sekarang juga mulai memakai primitive admin yang sama dengan list `Siswa/Guru/Staf` untuk:
  - tombol aksi utama
  - tombol aksi baris `Edit/Hapus`
  - badge status
  - switch/toggle
  - loading overlay global untuk semua aksi simpan/hapus utama pada halaman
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
  - blok teks rich text sederhana
  - blok gambar
  - urutan blok tersimpan dan dirender ulang di website publik
  - HTML editor disanitasi lewat helper `RichTextContent` agar tag/atribut berbahaya tidak tersimpan atau ikut tampil di publik
- baseline `Daftar Ulang` sekarang memakai referensi master:
  - `Jurusan`
  - `Jenis Tagihan`
  - serta nominal tagihan dan catatan per baris
- ringkasan operasional `Daftar Ulang` sekarang tampil dari konfigurasi tersebut pada status publik pendaftar dan detail admin `Data Pendaftar`; pembayaran daftar ulang masih belum menjadi ledger/payment gateway terpisah
- halaman publik PPDB sekarang menampilkan:
  - hero dan identitas instansi
  - alur pendaftaran
  - jadwal & biaya gelombang
  - konten persyaratan berbasis blok rich text/gambar
  - konten informasi berbasis blok rich text/gambar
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
  - mendukung pencatatan pembayaran PPDB per transaksi pada tabel `ppdb_registration_payments`
  - status pembayaran (`Belum Dibayar`, `Dibayar Sebagian`, `Lunas`, `Gratis`) sekarang dihitung dari pembayaran aktif
  - histori pembayaran PPDB mendukung pembatalan/void dengan alasan tanpa menghapus baris transaksi
  - mendukung konversi pendaftar menjadi siswa aktif setelah status dan pembayaran lolos
  - konversi otomatis membentuk data `students` + `member_cards`
- halaman publik website PPDB sekarang sudah punya jalur CTA ke form pendaftaran sesuai instansi aktif
- halaman publik form pendaftaran sekarang menampilkan ringkasan biaya dari setting PPDB aktif
- menu `Pembayaran PPDB` sekarang aktif untuk filter pendaftar, catat pembayaran, lihat histori, dan void pembayaran salah input

### 20. Lotus Reference & Anggota Completion Direction
- referensi video/WebP dan dokumen Lotus/Skoola dari `/Users/User/Desktop/lotus` sudah diringkas di `21_lotus_reference_audit.md`
- roadmap aktif penyelesaian `Anggota` sampai siap mendukung PPDB dicatat di `22_anggota_ppdb_completion_plan.md`
- fokus kerja aktif dikunci ke urutan:
  - Siswa/Guru/Staf
  - PPDB Pengaturan Web
  - website publik PPDB
  - formulir pendaftaran publik
  - Data Pendaftar admin
- targeted Akademik/navigation/seeder terakhir lulus `17 passed`, `261 assertions`; full suite terakhir lulus `151 passed`, `1007 assertions`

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
- pembayaran PPDB sudah masuk baseline operasional dengan ledger historis, void, dan sinkronisasi jurnal Finance; area yang belum final adalah kwitansi cetak/export, approval pembayaran, payment gateway, dan rekonsiliasi bank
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
  - `administration_invoice_payments`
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
- `Buat/Import Tagihan` sudah mendukung input CSV manual, upload file CSV, template unduhan, preview validasi per baris, dan import massal baris valid
- pembayaran Tagihan sekarang punya ledger historis per transaksi pada `administration_invoice_payments`, sehingga pembayaran bertahap/cicilan tercatat tanpa hanya menimpa agregat `paid_amount`
- ledger pembayaran Tagihan sekarang mendukung pembatalan/void dengan alasan, waktu void, dan user pembatal; baris pembayaran tidak dihapus agar histori audit tetap terbaca
- halaman `Laporan Pembayaran` sekarang menampilkan transaksi aktif dan dibatalkan, nominal aktif, serta aksi `Batalkan` untuk user dengan permission manage
- subhalaman Tagihan sudah memiliki Livewire component, route, breadcrumb, dan submenu sidebar masing-masing
- breadcrumb admin khusus untuk semua halaman Administrasi sudah tersedia

### 29. Finance Transaction Foundation
- modul `Keuangan` sekarang punya entry `Ringkasan` dan `Transaksi`
- route `finance.index` tersedia dan dilindungi permission `finance.view`
- route `finance.transactions.index` tersedia dan dilindungi permission `finance.view`
- aksi pencatatan transaksi keuangan dilindungi permission `finance.manage`
- tabel fondasi Keuangan sekarang tersedia:
  - `finance_accounts`
  - `finance_journal_entries`
  - `finance_journal_lines`
- `FinanceFoundationSeeder` menyiapkan akun default per instansi aktif:
  - kas operasional
  - pendapatan administrasi
  - pendapatan PPDB
  - beban operasional
- halaman `Transaksi Keuangan` sekarang mendukung input pemasukan dan pengeluaran kas manual dengan jurnal debit/kredit
- halaman `Ringkasan Keuangan` membaca data dari sumber operasional yang sudah ada:
  - saldo kas dan jurnal keuangan
  - tagihan administrasi
  - ledger pembayaran tagihan administrasi
  - donasi aktif
  - rekap per instansi
- pembayaran tagihan administrasi otomatis membuat jurnal pemasukan: debit kas dan kredit pendapatan administrasi
- void pembayaran tagihan administrasi otomatis membuat jurnal koreksi pembalik: debit pendapatan dan kredit kas
- pembayaran PPDB otomatis membuat jurnal pemasukan: debit kas dan kredit pendapatan PPDB
- void pembayaran PPDB otomatis membuat jurnal koreksi pembalik: debit pendapatan PPDB dan kredit kas
- pembayaran yang sudah dibatalkan/void tidak dihitung sebagai pembayaran aktif pada ringkasan keuangan, tetapi koreksinya tetap tercatat di jurnal
- belum ada approval multi-level, rekonsiliasi bank, export finance-grade, atau closing period; area tersebut tetap menunggu keputusan modul Keuangan final

### 30. PPDB Payment Ledger & Finance Sync
- tabel `ppdb_registration_payments` sekarang tersedia untuk menyimpan pembayaran PPDB per transaksi
- setiap pembayaran memiliki `receipt_number`, nominal, metode, tanggal bayar, catatan, pencatat, dan metadata void
- halaman `PPDB > Pembayaran PPDB` sekarang memakai Livewire component `Ppdb\PaymentsIndex`
- halaman `Pembayaran PPDB` mendukung:
  - search pendaftar
  - filter instansi
  - filter tahun ajaran
  - filter status pembayaran
  - ringkasan total tagihan, sudah dibayar, sisa tagihan, dan jumlah lunas/belum lunas
  - komposisi tagihan dari snapshot biaya pendaftaran
  - form catat pembayaran per pendaftar
  - histori pembayaran aktif maupun void
  - pembatalan pembayaran dengan alasan
- panel detail `Data Pendaftar` menampilkan nomor pendaftaran, total tagihan, sudah dibayar, sisa tagihan, status bayar, dan komposisi biaya secara read-only
- panel detail `Data Pendaftar` juga memakai alur catat pembayaran yang sama agar tidak ada jalur update status bayar yang melewati ledger
- metode pembayaran PPDB di admin memakai opsi terkontrol dengan default `Tunai`, sehingga pelunasan tunai cukup mencatat sisa tagihan sebagai transaksi ledger
- `PpdbRegistrationService` sekarang menjadi source of truth untuk:
  - `recordPayment`
  - `voidPayment`
  - `syncPaymentSummary`
- `payment_snapshot.components` menjadi struktur awal komposisi biaya yang dapat dipakai lagi saat integrasi payment gateway dibahas
- pembayaran PPDB aktif otomatis membuat jurnal Finance dengan source `PpdbRegistrationPayment`
- void pembayaran PPDB otomatis membuat jurnal pembalik dan mengoreksi saldo kas

### 31. PPDB Public Security & Audit Hardening
- route publik PPDB sekarang menolak akses untuk instansi nonaktif:
  - `/ppdb-site/{institution:code}`
  - `/ppdb-site/{institution:code}/pendaftaran`
  - `POST /ppdb-site/{institution:code}/pendaftaran`
- submit form PPDB publik sekarang memakai named rate limiter `ppdb-registration`
  - batas per menit per IP + instansi
  - batas per jam per IP + instansi
- form pendaftaran publik sekarang punya honeypot tersembunyi untuk menolak submit bot sederhana
- upload file pada form PPDB publik sekarang dibatasi ke tipe aman:
  - `pdf`
  - `jpg`
  - `jpeg`
  - `png`
  - `webp`
- perubahan penting PPDB sekarang masuk audit log:
  - submit pendaftaran publik
  - update workflow/status pendaftar
  - catat pembayaran PPDB
  - void pembayaran PPDB
  - konversi pendaftar menjadi siswa
- route/view PPDB admin tetap bisa dibuka oleh permission `ppdb.view`, sedangkan aksi mutasi tetap dilindungi `ppdb.update`
- jalur lama update status pembayaran langsung tanpa ledger dihapus dari service agar pembayaran PPDB selalu melewati `ppdb_registration_payments`

### 32. Global Security Headers Baseline
- middleware global `AddSecurityHeaders` sekarang menambahkan header defensif untuk semua response aplikasi:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
- `Strict-Transport-Security` hanya dikirim pada request HTTPS agar development HTTP lokal tidak salah state
- CSP belum dipaksakan karena perlu audit khusus terhadap Livewire, Vite, inline style/script, dan asset upload sebelum dibuat enforcing

### 33. PPDB Public Form Master Options & Money Input
- field standar form pendaftaran publik PPDB sekarang tidak lagi semuanya jatuh ke input teks bebas
- field yang sudah punya sumber master aktif sekarang dirender sebagai dropdown:
  - `Jurusan` dari master `majors`
  - `Jalur Penerimaan`, `Sistem Pendidikan`, dan `Jenis Tagihan` dari setting `Program Khusus`
  - `Pendidikan Ayah/Ibu` dari master `education_levels`
  - `Pekerjaan Ayah/Ibu` dari master `occupations`
- field referensi umum yang belum punya tabel tersendiri sekarang memakai katalog opsi PPDB terpusat:
  - kewarganegaraan
  - agama
  - status orang tua
  - bahasa keseharian
  - status tinggal
  - moda transportasi
  - disabilitas
  - tes buta warna
  - golongan darah
  - status pernikahan orang tua
- `Penghasilan Orang Tua` sekarang memakai tipe internal `money`
- `Formulir Kustom` sekarang mendukung jenis input `Uang`
- input uang pada form publik tampil sebagai format Rupiah saat diketik, tetapi disimpan sebagai angka pada `ppdb_registrations.submitted_data`
- detail `Data Pendaftar` menampilkan nilai `money` kembali sebagai Rupiah agar admin tidak membaca angka mentah
- konversi PPDB ke siswa sekarang membaca pekerjaan orang tua dari pilihan master jika tersimpan sebagai value/label dropdown

### 34. PPDB Public Registration Wizard & Submitter Flow
- form pendaftaran publik PPDB sekarang memakai wizard per section, bukan satu halaman panjang
- stepper ditampilkan di sisi kiri dan sticky pada desktop agar pendaftar tetap melihat posisi langkah saat mengisi form panjang
- area form aktif berada di sisi kanan; perpindahan langkah otomatis kembali ke awal panel form agar tidak terasa terseret ke bawah
- stepper menampilkan langkah aktif, total langkah, jumlah langkah yang sudah dilewati, dan daftar semua langkah
- field inti bawaan sistem (`Nama Lengkap`, tempat/tanggal lahir, jenis kelamin, no HP, alamat) sekarang digabung ke section standar `Data Diri Calon Siswa`, sehingga tidak ada lagi dua step data diri yang mirip
- field kustom yang kategorinya cocok dengan section standar tidak lagi dibuat sebagai section baru:
  - contoh `Kegiatan Anak di Luar Sekolah` dengan kategori `Data Diri Calon Siswa` masuk ke section standar `Data Diri Calon Siswa`
  - alias kategori umum seperti `Data Diri Siswa`, `Data Kesehatan`, `Data Orang Tua`, dan `Dokumen` diarahkan ke section standar terkait bila section itu tersedia
- mode pengisian sekarang dipilih di langkah pertama:
  - `Calon siswa sendiri` langsung lanjut ke data calon siswa
  - `Orang tua atau wali` wajib mengisi data pengisi terlebih dahulu
- data pengisi wali yang tersimpan:
  - nama pengisi
  - no HP pengisi
  - alamat pengisi
  - provinsi, kabupaten/kota, kecamatan, dan kelurahan/desa bila dipilih
- dropdown wilayah memakai open API wilayah Indonesia dari endpoint publik Emsifa di sisi browser
- jika API wilayah tidak tersedia, field alamat pengisi tetap menjadi fallback wajib untuk mode orang tua/wali
- helper copy pada form publik sekarang diarahkan untuk pendaftar/panitia, bukan keterangan internal developer
- no-JS fallback tetap aman: semua section tetap tampil dan tombol submit tetap tersedia

### 35. PPDB Public Invoice & Payment Method Selection
- form pendaftaran publik sekarang memiliki section `Pembayaran` sebagai langkah tersendiri
- metode pembayaran publik fase awal dibatasi ke opsi yang benar-benar tersedia untuk pendaftar:
  - `Tunai`
  - `QRIS`
- opsi admin tetap disiapkan untuk perluasan kanal pembayaran berikutnya:
  - `Transfer Bank`
  - `Virtual Account`
- submit pendaftaran publik sekarang membuat:
  - `registration_number`
  - `invoice_number`
  - `invoice_access_token`
  - `preferred_payment_method`
- setelah submit berhasil, pendaftar diarahkan ke halaman invoice publik pada `/ppdb-site/{institution:code}/invoice/{invoice_number}`
- akses invoice publik wajib memakai token `key`; invoice tanpa token atau token salah mengembalikan 404
- route invoice publik ikut scoped ke instansi melalui relasi `StaffInstitution::registrations()` agar invoice lintas instansi tidak bisa terbuka dari URL instansi lain
- halaman invoice publik menampilkan:
  - nomor invoice
  - nomor pendaftaran
  - data pendaftar ringkas
  - komposisi tagihan
  - total tagihan, minimum bayar, sudah dibayar, dan sisa tagihan
  - metode pembayaran yang dipilih
- pendaftar dapat mengganti metode pembayaran dari halaman invoice selama belum ada pembayaran tercatat dan status belum `Lunas`/`Gratis`
- perubahan metode pembayaran publik tercatat di audit log `ppdb.registrations.payment-method.updated`
- form pembayaran admin sekarang memakai `preferred_payment_method` pendaftar sebagai default saat panitia mencatat pembayaran manual
- validasi pembayaran PPDB dapat diberikan granular melalui permission `ppdb.payments.validate`; permission ini mengizinkan catat pembayaran dan void pembayaran tanpa otomatis memberi akses perubahan status pendaftar

### 36. PPDB Public Registration Status Tracking
- halaman publik `Cek Status Pendaftaran` sekarang tersedia pada `/ppdb-site/{institution:code}/status`
- halaman status memakai nomor pendaftaran sebagai input pencarian utama
- tracking publik mengambil tahapan dari `Pengaturan Web > Beranda > Alur Pendaftaran`
- urutan dan aktif/nonaktif tahapan mengikuti konfigurasi Beranda yang sama dengan website PPDB publik
- tahap `Pembayaran` menampilkan nomor invoice, status pembayaran, metode pembayaran, total tagihan, sudah dibayar, dan sisa tagihan
- admin `Data Pendaftar` sekarang dapat memindahkan pendaftar ke `Status Kustom` aktif dari `Pengaturan Web`, misalnya `Seleksi Administrasi`, `Ujian Tulis`, `Wawancara`, atau status lain yang disusun panitia
- status kustom aktif menjadi status awal pendaftar publik sesuai urutan pertama; bila belum ada status kustom aktif, sistem tetap fallback ke tahapan aktif dari Beranda
- status kustom nonaktif tidak muncul sebagai opsi status admin
- akses perubahan status pendaftar dapat diberikan granular melalui permission `ppdb.status.update`; permission lama `ppdb.update` tetap menjadi akses penuh untuk kompatibilitas role admin existing
- tahapan nonaktif di Beranda tidak tampil pada timeline publik
- halaman status tidak mengekspos `invoice_access_token`; invoice detail dan perubahan metode pembayaran tetap memakai link invoice bertoken
- website publik PPDB dan halaman invoice sekarang menyediakan tautan ke halaman cek status pendaftaran

### 37. PPDB Requirements & Information Rich Text
- tab `Persyaratan` dan `Informasi` pada `Pengaturan Web` sekarang memakai editor rich text ringan untuk blok teks
- toolbar editor mendukung paragraf, heading, bold, italic, underline, list, quote, link, dan clear formatting
- konten dari editor tetap disimpan sebagai HTML terkontrol pada JSON setting per instansi
- sanitizer backend hanya mengizinkan tag konten dasar seperti paragraf, heading, list, link aman, blockquote, dan tabel sederhana
- atribut berisiko seperti `onclick`, link `javascript:`, serta tag berbahaya seperti `script`, `style`, `iframe`, `object`, `embed`, `svg`, `math`, dan `form` dibuang sebelum konten disimpan/dirender
- halaman publik PPDB merender blok teks `Persyaratan` dan `Informasi` dengan style `.ppdb-rich-content` agar heading, list, link, quote, dan tabel terbaca rapi

### 38. PPDB Daftar Ulang Operational Summary
- `Daftar Ulang` tidak lagi hanya tersimpan sebagai konfigurasi pada `Pengaturan Web`
- halaman publik `Cek Status Pendaftaran` sekarang menampilkan kartu `Daftar Ulang` ketika alur Beranda memuat tahap daftar ulang atau ada komponen biaya daftar ulang
- ringkasan publik daftar ulang menampilkan status, total biaya daftar ulang, komposisi biaya sesuai jurusan pendaftar, kelengkapan data wajib dari snapshot form, dan kontak panitia bila tersedia
- detail admin `Data Pendaftar` sekarang menampilkan `Ringkasan Daftar Ulang` dengan total biaya, komponen biaya, dan data wajib yang belum lengkap
- biaya daftar ulang masih bersifat ringkasan operasional; ledger pembayaran aktif saat ini tetap untuk tagihan pendaftaran PPDB

### 39. Akademik Foundation & Presensi Recap
- permission `academic.view` dan `academic.manage` sekarang masuk registry RBAC
- modul sidebar `Akademik` sekarang memiliki route aktif:
  - `Ringkasan`
  - `Kelas`
  - `Mata Pelajaran`
  - `Presensi`
- tabel `academic_subjects` tersedia untuk master mata pelajaran awal per instansi, tingkat, dan jurusan
- tabel `academic_attendances` tersedia untuk presensi akademik dengan scope:
  - presensi harian siswa
  - presensi harian guru/staf
  - presensi mapel guru
- seeder `AcademicModuleSeeder` menambahkan baseline mapel awal seperti `Bahasa Indonesia`, `Matematika`, `Ilmu Pengetahuan Alam`, dan `Bahasa Inggris`
- halaman `Akademik > Ringkasan` tersedia pada `/academic` dan sekarang berperan sebagai ringkasan operasional, bukan halaman gabungan untuk semua submenu
- halaman `Akademik > Kelas` tersedia pada `/academic/classes` dan menampilkan daftar kelas, tahun ajaran, tingkat, jurusan, jumlah siswa, dan jumlah jadwal
- halaman `Akademik > Mata Pelajaran` tersedia pada `/academic/subjects` dan menampilkan master mapel, instansi, tingkat, jurusan, JP, dan jumlah jadwal
- halaman rekap presensi sekarang dipisah menjadi route sendiri:
  - `Rekap Siswa` -> `/academic/attendances/students`
  - `Rekap Guru & Staf` -> `/academic/attendances/staff`
  - `Rekap Guru Mapel` -> `/academic/attendances/subjects`
- route lama `/academic/attendances` tetap ada sebagai redirect ke `/academic/attendances/students`
- nilai detail belum dimasukkan sebagai workflow aktif; tugas dan rapor sudah lanjut ke fondasi baca/filter pada milestone Akademik berikutnya

### 40. Akademik Jadwal Pelajaran Foundation
- tabel `academic_schedules` tersedia untuk jadwal pelajaran mingguan per tahun ajaran, kelas, mata pelajaran, guru, hari, jam, ruang, dan status aktif
- enum `AcademicWeekday` menjadi katalog hari untuk filter dan tampilan jadwal
- model `AcademicSchedule` memiliki relasi ke:
  - instansi
  - tahun ajaran
  - kelas
  - mata pelajaran
  - guru
- `AcademicModuleSeeder` sekarang dapat menambahkan jadwal contoh ketika data guru dummy sudah tersedia
- urutan `DatabaseSeeder` disesuaikan agar dummy guru/siswa tersedia sebelum seeder Akademik membuat jadwal contoh
- route `Akademik > Jadwal` tersedia pada `/academic/schedules`
- sidebar dan breadcrumb admin sekarang mengenali menu `Jadwal` sebagai fitur aktif
- halaman `Akademik > Jadwal` menyediakan filter:
  - instansi
  - tahun ajaran
  - kelas
  - guru
  - hari
- halaman `Akademik > Jadwal` sekarang juga menyediakan pagination operasional agar daftar slot mingguan tetap aman dipakai saat data bertambah
- halaman `Akademik > Jadwal` sekarang sudah punya modal create/edit, toggle status, dan delete aman untuk slot jadwal
- create jadwal sekarang wajib mengacu ke `Kelas Tahun Ajaran`, lalu sistem menurunkan relasi instansi dan tahun ajaran dari kelas terpilih agar data tidak tercampur
- halaman `Akademik > Jadwal` sekarang dapat dibuka dengan query konteks `institution`, `year`, `classroom`, dan `create=1` untuk langsung membuka form tambah jadwal pada kelas tahun ajaran tertentu
- tabel `Akademik > Kelas > Kelas Tahun Ajaran` sekarang memiliki aksi `Tambah Jadwal` agar admin bisa langsung mengatur mapel, guru, hari, dan jam dari baris kelas yang dipilih
- form tambah jadwal sekarang menampilkan pilihan kelas tahun ajaran tanpa mewajibkan instansi dipilih lebih dulu; setelah kelas dipilih, instansi dan tahun ajaran otomatis mengikuti kelas tersebut
- pilihan mata pelajaran dan guru pada form tambah jadwal sekarang dipaksa refresh berdasarkan kelas terpilih, serta menampilkan pesan jika master mapel/guru untuk konteks kelas tersebut memang belum tersedia
- edit jadwal sengaja mengunci relasi instansi, tahun ajaran, dan kelas; popup edit dipakai hanya untuk memperbarui mapel, guru, hari, jam, ruang, catatan, urutan, dan status
- pilihan mapel saat create/edit sekarang mengikuti konteks instansi, tingkat, dan jurusan dari kelas yang dipilih
- sistem sekarang menolak bentrok jadwal pada:
  - kelas yang sama di jam yang beririsan
  - guru yang sama di jam yang beririsan
- delete aman untuk jadwal sekarang ditolak jika slot tersebut sudah dipakai oleh presensi guru mapel
- halaman `Akademik > Ringkasan` sekarang ikut menampilkan jumlah jadwal mingguan dan cuplikan jadwal pelajaran aktif

### 41. Akademik Input Presensi
- route `Akademik > Input Presensi` tersedia pada `/academic/attendances/input`
- akses input presensi dibatasi oleh permission `academic.manage`; user dengan `academic.view` saja tetap dapat membaca rekap tetapi tidak dapat membuka halaman input
- halaman input presensi mendukung tiga mode:
  - presensi harian siswa
  - presensi harian guru & staf
  - presensi mapel guru berdasarkan jadwal pelajaran
- input presensi siswa mewajibkan filter kelas agar daftar siswa tidak terlalu luas
- input presensi mapel mewajibkan pilihan jadwal, lalu menyimpan relasi `academic_schedule_id` agar rekap guru mapel bisa dilacak ke slot jadwal
- service `AcademicAttendanceEntryService` menangani upsert record presensi agar logic simpan tidak berada di Livewire component
- tabel `academic_attendances` sekarang memiliki kolom `academic_schedule_id` nullable untuk menghubungkan presensi mapel dengan `academic_schedules`
- halaman rekap presensi menyediakan tombol `Input Presensi` untuk user yang memiliki permission kelola
- permission lokal perlu disinkronkan ulang lewat `RolesAndPermissionsSeeder` agar `academic.view` dan `academic.manage` tersedia di database existing
- sidebar `Akademik` sekarang mengembalikan item dari OCR Lotus/Skoola sebagai peta kerja:
  - `Presensi > Rekap Siswa`
  - `Presensi > Rekap Guru & Staf`
  - `Presensi > Rekap Guru Mapel`
  - `Presensi > Input Presensi`
  - `Presensi Kegiatan`
  - `Tugas`
  - `Kalender Akademik`
  - `Rapor Siswa`
- item OCR tersisa saat itu ditampilkan sebagai peta kerja; pada milestone berikutnya `Presensi Kegiatan`, `Tugas`, `Kalender Akademik`, dan `Rapor Siswa` sudah memiliki route dan halaman baca/filter sendiri
- submenu built yang dipisah di sidebar sekarang memiliki halaman sendiri, bukan query/anchor ke halaman ringkasan yang sama:
  - `Kelas` -> `/academic/classes`
  - `Mata Pelajaran` -> `/academic/subjects`
  - `Rekap Siswa` -> `/academic/attendances/students`
  - `Rekap Guru & Staf` -> `/academic/attendances/staff`
  - `Rekap Guru Mapel` -> `/academic/attendances/subjects`
- active state sidebar untuk submenu Akademik sekarang mengikuti route khusus masing-masing submenu
- halaman `Akademik > Input Presensi` tetap membaca query `mode` sebagai state awal Livewire
- validasi test mencakup:
  - admin dapat membuka halaman `Kelas`, `Mata Pelajaran`, dan tiga halaman rekap presensi terpisah
  - admin dapat membuka halaman input
  - staff view-only ditolak dari halaman input
  - admin dapat menyimpan presensi harian siswa
  - admin dapat menyimpan presensi guru mapel dari jadwal

### 42. Akademik Remaining OCR Foundation
- item OCR Akademik tersisa sekarang tidak lagi placeholder `Segera`
- route aktif baru:
  - `Akademik > Presensi Kegiatan` -> `/academic/activity-attendances`
  - `Akademik > Tugas` -> `/academic/assignments`
  - `Akademik > Kalender Akademik` -> `/academic/calendar`
  - `Akademik > Rapor Siswa` -> `/academic/report-cards`
- sidebar admin dan breadcrumb sekarang mengenali keempat route tersebut sebagai fitur aktif dengan permission `academic.view`
- active state sidebar untuk `Presensi Kegiatan`, `Tugas`, `Kalender Akademik`, dan `Rapor Siswa` mengikuti route masing-masing, bukan halaman ringkasan atau submenu lain
- tabel `academic_events` tersedia untuk kalender akademik dan kegiatan sekolah
- tabel `academic_assignments` tersedia untuk daftar tugas per tahun ajaran, kelas, mapel, guru, tenggat, status, dan jumlah pengumpulan
- tabel `academic_report_cards` tersedia untuk ringkasan rapor siswa per tahun ajaran, kelas, semester, status, nilai rata-rata, dan ringkasan presensi
- tabel `academic_attendances` sekarang memiliki `academic_event_id` nullable agar presensi kegiatan bisa dikaitkan ke agenda kegiatan
- enum baru:
  - `AcademicEventCategory`
  - `AcademicAssignmentStatus`
  - `AcademicReportStatus`
- `AcademicAttendanceScope` menambahkan scope `activity_student` untuk presensi kegiatan siswa
- `AcademicModuleSeeder` sekarang menambahkan contoh:
  - kegiatan `Upacara dan Pembinaan Senin`
  - agenda `Penilaian Tengah Semester`
  - tugas `Latihan Persamaan Linear` dan `Analisis Teks Eksposisi`
  - presensi kegiatan untuk siswa contoh
  - rapor `Semester 1` untuk siswa contoh yang berada di kelas akademik seed
- halaman baru saat ini bersifat baca/filter sebagai fondasi operasional; CRUD penuh tugas, agenda, rapor, dan input presensi kegiatan belum dibuat
- validasi test mencakup:
  - admin dapat membuka empat halaman OCR Akademik tersisa
  - halaman menampilkan data seeded khusus, bukan halaman gabungan kosong
  - sidebar active state untuk route OCR tersisa tidak saling menangkap
  - seeder baseline membuat event, tugas, dan rapor contoh

### 43. Akademik Instansi dan Fondasi Relasi Kelas
- fondasi akademik sekarang dipisah lebih tegas antara:
  - `classroom_templates` sebagai master kelas per instansi
  - `classrooms` sebagai kelas aktif per tahun ajaran
  - `student_classroom_assignments` sebagai histori penempatan siswa per tahun ajaran dan kelas
- tabel `classrooms` sekarang menyimpan `institution_id` dan `classroom_template_id` agar nama/kode kelas yang sama tidak bercampur antar instansi
- alur penempatan siswa sekarang ikut tersinkron saat create/update siswa melalui `StudentManagementService`
- seed master data siswa sekarang membuat:
  - master kelas `7A` dan `8A` untuk instansi SMP
  - master kelas `10 IPA 1` dan `10 IPS 1` untuk instansi SMA
  - kelas aktif tahun ajaran `2026/2027` yang tertaut ke master kelas masing-masing
  - histori `student_classroom_assignments` untuk data siswa contoh
- seed guru akademik dan seeder akademik sekarang diarahkan ke instansi yang sama dengan kelas akademik `10 IPA 1`, sehingga relasi mapel, jadwal, presensi, dan rapor tidak lagi lintas-instansi secara tidak sengaja
- halaman baca/filter akademik (`Kelas`, `Mata Pelajaran`, `Jadwal`, `Tugas`, `Presensi`) sekarang membuka filter instansi dalam keadaan netral (`semua instansi`) agar data tidak tampak kosong saat instansi aktif pertama tidak memiliki data akademik
- milestone ini tidak lagi berhenti di fondasi data saja; `Akademik > Kelas` sekarang sudah punya dua mode kerja yang operasional:
  - `Master Kelas Instansi` dengan modal create/edit, toggle status, dan delete aman bila belum dipakai
  - `Kelas Tahun Ajaran` dengan modal create/edit, toggle status, dan delete aman bila belum dipakai
- pembentukan `Kelas Tahun Ajaran` sekarang wajib memilih `Master Kelas`, lalu sistem mewariskan `institution_id`, `grade_level_id`, dan `major_id` dari master agar relasi tidak tercampur
- edit `Kelas Tahun Ajaran` sengaja mengunci relasi instansi, tahun ajaran, dan master kelas; yang bisa diubah dari popup edit adalah data operasional seperti nama, kode, urutan tampil, dan status
- dari baris `Kelas Tahun Ajaran`, admin sekarang bisa masuk langsung ke form tambah jadwal kelas tersebut; ini menegaskan urutan kerja kelas tahun ajaran -> jadwal mapel/guru -> penempatan siswa
- delete aman sekarang dibedakan:
  - master kelas ditolak jika sudah dipakai kelas tahun ajaran, penempatan siswa, atau jadwal
  - kelas tahun ajaran ditolak jika sudah dipakai siswa, histori penempatan, jadwal, presensi, tugas, atau rapor
- pekerjaan lanjutan untuk domain akademik saat ini tersisa terutama pada manajemen penempatan siswa per kelas/tahun ajaran dan workflow akademik lanjutan di atas fondasi jadwal yang sekarang sudah operasional

### 44. Akademik Penempatan Siswa Kelas Tahun Ajaran
- route `Akademik > Kelas > Penempatan Siswa` tersedia pada `/academic/classes/{classroom}/students`
- dari tab `Kelas Tahun Ajaran`, admin sekarang memiliki aksi `Atur Siswa` untuk membuka halaman penempatan siswa khusus kelas tersebut
- tab `Kelas Tahun Ajaran` sekarang menampilkan panel khusus `Penempatan siswa per kelas tahun ajaran` dengan dropdown kelas dan tombol `Atur Penempatan Siswa`, sehingga workflow penempatan tidak tersembunyi di kolom aksi tabel
- kolom `Siswa` pada tabel kelas tahun ajaran sekarang menjadi entry point langsung ke halaman penempatan siswa untuk kelas tersebut
- halaman penempatan siswa dibuat sebagai halaman terpisah, bukan popup, karena workflow ini bersifat bulk dan perlu ruang untuk daftar siswa aktif, pencarian kandidat, tanggal mulai/selesai, dan catatan histori
- halaman penempatan menampilkan konteks tetap:
  - instansi
  - tahun ajaran
  - kelas
  - tingkat
  - jurusan
- admin dapat memilih beberapa siswa dari instansi yang sama lalu menempatkannya ke kelas tahun ajaran terpilih
- saat siswa ditempatkan, sistem memperbarui `students.academic_year_id`, `students.grade_level_id`, `students.classroom_id`, dan `students.major_id` mengikuti kelas target
- histori `student_classroom_assignments` tetap disimpan; penempatan aktif lama dinonaktifkan ketika siswa dipindah ke kelas lain
- admin dapat mengeluarkan siswa dari kelas aktif; histori penempatan ditutup dengan tanggal keluar dan data siswa dilepas dari `classroom_id`
- halaman ini menjadi langkah operasional setelah pembentukan kelas tahun ajaran dan sebelum workflow lanjutan seperti presensi harian siswa, rapor, dan kenaikan kelas

### 45. Akademik Kurikulum, Penawaran Mapel, dan Jadwal Siswa
- flow akademik sekarang mengikuti arah PRD `perubahan_kelas_hingga_jadwal.md` dari kurikulum hingga jadwal siswa:
  - `curriculums`
  - `academic_terms`
  - `academic_periods`
  - `subject_offerings`
  - `teaching_assignments`
  - `teaching_assignment_teachers`
  - `schedule_entries`
- tabel instansi sekarang menyimpan konfigurasi akademik seperti tingkat, mode term, default kurikulum, durasi JP, batas JP harian, dan hari sekolah
- `Kelas Tahun Ajaran` sekarang dapat ditautkan ke periode akademik dan ruang agar kelas tidak hanya bergantung pada tahun ajaran global
- `Mata Pelajaran` sekarang memisahkan master mapel dan penawaran mapel per kurikulum, instansi, tingkat, jurusan, dan periode akademik
- form jadwal sekarang membaca opsi mapel dari `subject_offerings`, sehingga pilihan mapel mengikuti konteks kelas/periode akademik
- penyimpanan jadwal legacy `academic_schedules` sekarang ikut menyinkronkan `schedule_entries` agar jadwal operasional baru tetap kompatibel dengan presensi existing
- siswa memiliki halaman jadwal:
  - `portal/siswa/jadwal` untuk portal siswa aktif
  - `students/{student}/schedule` untuk admin yang memiliki izin melihat siswa
- jadwal siswa diturunkan dari penempatan kelas aktif siswa, kelas/periode akademik, `schedule_entries`, assignment mapel, dan guru pengajar
- seeder akademik sekarang membuat kurikulum, periode akademik, penawaran mapel, teaching assignment, homeroom, ruang, slot waktu, dan schedule entry contoh

### 46. Penyelesaian PRD Akademik v2 dan Flow Jadwal
- konsep PRD `perubahan_kelas_hingga_jadwal.md` dilengkapi sampai flow operasional:
  - Tahun Ajaran global dan Periode Akademik per instansi
  - Kurikulum dan penawaran mapel per konteks instansi/tingkat/jurusan/periode
  - Kelas Tahun Ajaran dengan detail periode, ruang, wali, siswa, mapel, dan jadwal
  - Penugasan guru berbasis `teaching_assignment_teachers` untuk `LEAD`, `CO_TEACHER`, dan pergantian aktif
  - Jadwal siswa, jadwal guru, dan jadwal kelas dari `schedule_entries`
  - Promosi kelas dengan preview/dry-run sebelum commit
- constraint database ditambahkan untuk menjaga aturan utama PRD:
  - tahun ajaran unik global berdasarkan nama, dengan status aktif yang boleh lebih dari satu agar tahun berjalan dan tahun persiapan bisa dipakai bersamaan
  - periode dasar tahun ajaran hanya `Ganjil` dan `Genap`; periode operasional tetap mengikuti konteks instansi
  - periode akademik aktif tunggal per instansi
  - penawaran mapel unik berdasarkan konteks kurikulum/periode/tingkat/jurusan
  - wali utama aktif tunggal per kelas
  - penempatan siswa aktif tunggal per periode
  - guru `LEAD` aktif tunggal per assignment
  - jadwal tidak bentrok untuk kelas, ruang, dan guru lead pada slot yang sama
- operasi penggantian wali kelas dan guru pengampu dibuat append-only: row lama ditutup, row baru dibuat, sehingga histori tetap bisa diaudit
- halaman baru tersedia untuk:
  - `Akademik > Tahun Ajaran`
  - `Akademik > Penugasan Guru`
  - `Akademik > Promosi Kelas`
  - detail `Akademik > Kelas`
  - portal jadwal guru
- API akademik minimal tersedia untuk konsumsi jadwal dan workflow PRD:
  - jadwal siswa
  - jadwal guru
  - jadwal kelas
  - pembuatan tahun ajaran
  - assign/replace wali kelas
  - assign guru pengampu
  - preview dan commit promosi kelas
- halaman `Mata Pelajaran` sekarang memiliki workflow salin penawaran antar kurikulum/periode agar setup kurikulum tidak perlu diinput ulang dari nol
- seeder akademik dan master siswa disesuaikan untuk membuat data fresh yang mencakup tahun berjalan, periode, penawaran mapel, assignment guru, jadwal, wali kelas, kelas target tahun berikutnya, dan contoh flow promosi kelas

### 47. Konfigurasi Jam Pelajaran Per Instansi
- halaman `Akademik > Jadwal Pelajaran` sekarang memiliki modal `Atur Jam Pelajaran` untuk konfigurasi per instansi:
  - jam mulai pelajaran
  - durasi 1 JP dalam menit
  - jam istirahat pertama dan kedua dalam format mulai-selesai
  - maksimal JP per hari
- form tambah/edit jadwal tidak lagi mengandalkan input jam mulai dan jam selesai manual; operator memilih `Mulai JP Ke` dan `Jumlah JP Pertemuan`
- backend menghitung `start_time` dan `end_time` dari konfigurasi instansi, termasuk melewati interval istirahat, sehingga satu mapel bisa punya jumlah JP berbeda di hari berbeda
- `academic_schedules` sekarang menyimpan `start_slot_number` dan `jp_count` sebagai jejak operasional jadwal
- `staff_institutions` sekarang menyimpan `lesson_breaks` sebagai konfigurasi istirahat per instansi
- seeder akademik disesuaikan agar jadwal contoh memakai konfigurasi JP instansi dan slot JP yang eksplisit

### 48. Friendly Database Error Handling
- bootstrap exception handler sekarang menangani `QueryException`, `PDOException`, dan `LostConnectionException`
- request web yang terkena error database menampilkan halaman sistem `errors.database` dengan status `503`, bukan halaman crash Laravel
- request API atau JSON yang terkena error database mengembalikan pesan JSON generik dengan status `503`
- halaman error database tidak memanggil auth atau query database tambahan agar aman ketika koneksi database sedang bermasalah
- detail teknis seperti `SQLSTATE`, query SQL, binding, host, credential, dan stack trace tidak ditampilkan ke antarmuka pengguna

### 49. Standarisasi Akses Record, API Envelope, dan Render Read-Only
- `RecordAccessService` ditambahkan sebagai pintu reusable untuk memeriksa akses record berbasis role, profile pengguna, dan instansi
- API jadwal siswa, jadwal guru, dan jadwal kelas sekarang melakukan authorization per record, bukan hanya izin global seperti `students.view`
- route web detail kelas, penempatan siswa, jadwal siswa, dan jadwal guru ikut memeriksa scope record sebelum menampilkan halaman
- API response helper `ApiResponse` ditambahkan agar endpoint baru dan endpoint auth memakai envelope `data` atau `message` yang konsisten
- endpoint API akademik dan auth mulai diseragamkan ke pola response tersebut
- validasi dan otorisasi endpoint API akademik dipindahkan ke FormRequest agar rules, route-model authorization, dan controller orchestration lebih terpisah
- response API untuk validation error dan not found distandarkan ke pesan aman internal sistem, bukan pesan teknis Laravel/model
- promosi kelas sekarang menolak decision yang tidak dikenal agar input bebas tidak diam-diam diproses sebagai promosi
- list siswa, guru, staf, dan pendaftar PPDB memakai scope instansi reusable agar user non-platform tidak melihat data lintas instansi meskipun memiliki permission view
- route/form edit siswa, guru, dan staf menambahkan guard record-level sehingga permission update saja tidak cukup untuk mengedit record instansi lain
- halaman public foundation, profil instansi, dan PPDB preview memakai metode read-only default agar GET/render tidak membuat record pengaturan secara diam-diam
- opsi mata pelajaran pada form jadwal tidak lagi membuat periode akademik saat render; pembuatan/ensure data tetap berada pada alur write eksplisit
- halaman error `403`, `419`, `429`, dan `500` ditambahkan agar production tidak jatuh ke tampilan error Laravel standar

### 50. Optimasi Query List, Statistik, dan Index Awal
- repository list siswa, guru, staf, dan pendaftar PPDB dikurangi eager-load detail yang tidak dipakai tabel agar payload per halaman lebih ringan
- statistik jadwal dan mata pelajaran tidak lagi hydrate semua row hanya untuk menghitung total/aktif/distinct; perhitungan dipindahkan ke aggregate SQL
- migration index performa ditambahkan untuk filter/sort inti: siswa, guru, staf, PPDB, jadwal, mata pelajaran, penawaran mapel, schedule entries, dan penempatan siswa
- query konflik jadwal didukung index komposit `classroom/teacher + day + start/end time` agar validasi bentrok tetap murah saat data jadwal bertambah
- scope instansi sebelumnya tetap dipertahankan sehingga index mengikuti pola akses paling sering: filter instansi terlebih dahulu, lalu status/tahun/kelas/tipe/sort nama

### 51. Production Security Hardening
- halaman status publik PPDB sekarang membutuhkan `registration_number` dan `access_key`, sehingga nomor pendaftaran yang mudah ditebak tidak cukup untuk membuka status, invoice, dan data pendaftar
- `invoice_access_token` disembunyikan dari serialisasi model dan tidak dirender ulang ke input status publik setelah dipakai
- pencarian status PPDB memuat relasi detail hanya setelah access key cocok agar request gagal tetap murah dan tidak membuka data tambahan
- validasi upload foto siswa, guru, dan staf memakai MIME allowlist, bukan hanya ekstensi file
- preview upload Livewire untuk foto/gambar menangani file yang tidak bisa dipratinjau tanpa membuat halaman crash
- helper referensi JSON PPDB pada master data mengunci nama kolom raw SQL dengan allowlist sebelum query `whereRaw`
- middleware security headers mendukung `Content-Security-Policy` berbasis konfigurasi untuk deployment production tanpa memaksa CSP pada lokal/Vite
- bootstrap middleware menyiapkan `TRUSTED_PROXIES` agar request HTTPS di belakang reverse proxy tetap terdeteksi benar untuk HSTS dan URL aman
- `.env.example` menambahkan baseline env security untuk secure cookie, http-only session, same-site session, trusted proxy, dan CSP

### 52. Mobile API Login Kartu dan Proteksi File PPDB
- siswa dan guru sekarang memiliki jalur login mobile melalui `POST /api/v1/auth/card-login` menggunakan `role`, `card_number`, dan PIN
- PIN kartu disimpan sebagai hash pada `member_cards.pin_hash`; nilai PIN asli tidak disimpan dan tidak dikirim ulang
- login kartu hanya valid untuk profile siswa/guru yang aktif, user tertaut yang aktif, dan role yang cocok dengan jenis profile
- akun mobile siswa/guru dapat diprovision dari service manajemen siswa/guru dan seeder, dengan PIN awal seed dikendalikan melalui `SEED_MOBILE_PIN`
- limiter `api-login` sekarang memakai identifier `email` atau `card_number` ditambah IP, sehingga login kartu tidak jatuh ke throttle IP-only
- perubahan PIN atau penghapusan kartu mencabut access token Sanctum dan refresh token API aktif milik user terkait
- upload dokumen PPDB memakai konfigurasi disk khusus `CENDEKIA_PPDB_UPLOAD_DISK` dengan default `minio`, terpisah dari disk media publik untuk logo/foto web
- detail pendaftar PPDB tidak lagi merender URL storage publik langsung untuk dokumen upload; file dibuka melalui route admin `ppdb.applicants.files.show`
- route file PPDB dilindungi auth, permission `ppdb.view`, dan `RecordAccessService::canViewPpdbRegistration()` agar akses record tetap mengikuti scope instansi

### 53. Standar Storage Dokumen MinIO
- konfigurasi storage dokumen dipusatkan melalui `CENDEKIA_DOCUMENT_DISK`, dengan default `minio`
- `CENDEKIA_PPDB_UPLOAD_DISK` mengikuti `CENDEKIA_DOCUMENT_DISK` bila tidak dioverride, sehingga dokumen PPDB tidak kembali ke disk lokal secara tidak sengaja
- disk `minio` memakai `S3_VISIBILITY=private` sebagai default `.env.example`, dan upload dokumen PPDB tetap memaksa object visibility `private`; dokumen dibaca melalui route/controller terotorisasi, bukan URL publik bucket
- struktur folder dokumen PPDB dirapikan menjadi `documents/ppdb/{kode-instansi}/{tahun-ajaran}/{nomor-pendaftaran}/{field}/file`, sehingga object storage tetap mudah diaudit per domain, instansi, periode, dan pendaftar
- media publik seperti logo, galeri, dan foto profil tetap memakai `CENDEKIA_MEDIA_DISK` agar kategori file publik dan dokumen sensitif tidak tercampur

### 54. Audit Log Export dan Retention Archive
- audit log tetap menjadi event aplikasi yang dipersist ke tabel `audit_logs`, tetapi schema sekarang dilengkapi metadata operasional:
  - `institution_id`
  - `severity`
  - `source`
  - `outcome`
  - `request_id`
  - `retention_until`
- tabel `audit_log_archives` ditambahkan untuk mencatat hasil arsip audit log ke object storage, termasuk disk, path, jumlah record, ukuran file, checksum, periode data, cutoff, dan filter
- halaman `Audit Log` sekarang memiliki tombol `Download CSV` yang mengikuti filter search/kategori aktif
- route export `audit-logs.export` dilindungi permission `audit-logs.view` dan mengalirkan file CSV tanpa menyimpan payload besar di database
- command `audit-logs:archive-prune` mengarsipkan log yang melewati retention ke disk arsip, default `minio`, lalu menghapus record lama dari DB setelah file arsip berhasil dibuat
- scheduler menjalankan command retention setiap hari sesuai `CENDEKIA_AUDIT_ARCHIVE_SCHEDULE`, default `02:30`, dengan lock agar tidak tumpang tindih
- konfigurasi retention dapat diatur lewat:
  - `CENDEKIA_AUDIT_RETENTION_DAYS`
  - `CENDEKIA_AUDIT_ARCHIVE_DISK`
  - `CENDEKIA_AUDIT_ARCHIVE_PATH`
  - `CENDEKIA_AUDIT_ARCHIVE_SCHEDULE`

### 55. Excel Bulk Import/Export Data Awal
- dependency runtime `phpoffice/phpspreadsheet` ditambahkan agar import/export data awal memakai file Excel `.xlsx`, bukan CSV
- helper `ExcelWorkbook` menjadi pintu baca/tulis workbook, validasi header wajib, pembatasan maksimal baris, streaming download, dan proteksi formula injection pada nilai export
- template import Excel sekarang menambahkan sheet `Referensi` dan dropdown native Excel pada kolom master data agar admin tidak mengetik kode bebas yang rawan salah
- halaman daftar siswa, guru, dan kelas sekarang memiliki panel reusable `x-admin.excel-actions` untuk download template, export data, dan upload import Excel
- import siswa memakai `nis` sebagai kunci update, lalu mengaitkan data ke `institution_code`, `academic_year`, `classroom_code`, data kartu, dan PIN mobile bila diisi
- import guru memakai `employee_number` sebagai kunci update, lalu mengaitkan data ke `institution_code`, `teacher_type_code`, data kartu, dan PIN mobile bila diisi
- update import siswa/guru mempertahankan kartu lama bila kolom kartu dikosongkan, sehingga upload koreksi data tidak menghapus kartu secara tidak sengaja
- import kelas mendukung dua tipe: `templates` untuk master kelas dan `instances` untuk kelas tahun ajaran; keduanya memakai kode operasional yang bisa diisi admin, bukan UUID internal
- route Excel dilindungi permission backend: export memakai permission view, import/template memakai permission create/manage, dan import siswa/guru membutuhkan create serta update karena bersifat upsert
- service import tetap memeriksa `RecordAccessService` agar user non-platform tidak bisa import atau update data lintas instansi
