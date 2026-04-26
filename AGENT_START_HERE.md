# Agent Start Here

Dokumen ini adalah pintu masuk tercepat untuk memahami context project `Cendekia` tanpa harus membaca semua dokumen dari awal.

## Cara Pakai

1. Baca file ini terlebih dahulu.
2. Buka code yang relevan dengan task saat ini.
3. Lanjutkan ke dokumen referensi yang disebut di bawah sesuai area kerja.

Jika task utamanya adalah `build ulang` project berdasarkan baseline aktif, mulai dari [v2/README.md](v2/README.md) setelah membaca file ini.

## Source of Truth

Urutan prioritas context untuk project ini:

1. Implementasi code yang sedang aktif
2. [15_initial_setup_progress.md](15_initial_setup_progress.md)
3. [16_testing_documentation.md](16_testing_documentation.md)
4. [18_project_start_charter.md](18_project_start_charter.md)
5. [14_core_foundation_prd_roadmap.md](14_core_foundation_prd_roadmap.md)
6. Dokumen per modul bila memang diperlukan

Jika ada konflik antara dokumen lama dan code sekarang, ikuti code yang aktif dan dokumen `15/16/18`.

## Current Baseline

- Stack aktif: `Laravel 13`, `Blade`, `Livewire 3`, `Volt`, `PostgreSQL`, `Redis`
- Broker email password sementara aktif: `RabbitMQ`
- Media upload aktif diarahkan ke `R2` melalui disk configurable `cendekia.storage.media_disk`
- Web auth aktif: `Breeze` berbasis session
- Recovery password web aktif lewat halaman `forgot-password` yang menerbitkan password sementara acak lalu mem-publish pesan email ke RabbitMQ
- API auth aktif: `Sanctum` + refresh token custom pada endpoint `/api/v1/auth/*`
- Worker email RabbitMQ aktif pada command `php artisan rabbitmq:consume-emails`
- Shell admin aktif memakai sidebar modular berbasis dokumentasi modul sekolah
- User memakai:
  - UUID
  - soft delete
  - status akun
  - `must_change_password` sebagai pengingat keamanan, bukan blocker route
  - `last_login_at`
  - `last_login_ip`
- User sekarang terhubung ke identity domain via polymorph `profileable`
  - `staff_profiles`
  - `teachers`
  - `students`
  - `parent_profiles`
- Modul `Staf` sekarang sudah punya halaman management sendiri pada:
  - [app/Livewire/Staff/Index.php](app/Livewire/Staff/Index.php)
  - [app/Livewire/Staff/Form.php](app/Livewire/Staff/Form.php)
  - [resources/views/staff/index.blade.php](resources/views/staff/index.blade.php)
  - [resources/views/livewire/staff/index.blade.php](resources/views/livewire/staff/index.blade.php)
  - [resources/views/staff/create.blade.php](resources/views/staff/create.blade.php)
  - [resources/views/staff/edit.blade.php](resources/views/staff/edit.blade.php)
  - [resources/views/livewire/staff/form.blade.php](resources/views/livewire/staff/form.blade.php)
- Modul `Guru` sekarang juga sudah punya halaman management sendiri pada:
  - [app/Livewire/Teachers/Index.php](app/Livewire/Teachers/Index.php)
  - [app/Livewire/Teachers/Form.php](app/Livewire/Teachers/Form.php)
  - [resources/views/teachers/index.blade.php](resources/views/teachers/index.blade.php)
  - [resources/views/livewire/teachers/index.blade.php](resources/views/livewire/teachers/index.blade.php)
  - [resources/views/teachers/create.blade.php](resources/views/teachers/create.blade.php)
  - [resources/views/teachers/edit.blade.php](resources/views/teachers/edit.blade.php)
  - [resources/views/livewire/teachers/form.blade.php](resources/views/livewire/teachers/form.blade.php)
- Modul `PPDB` sekarang sudah punya submenu admin pada modul `Anggota`:
  - `Pengaturan Web`
  - `Data Pendaftar`
  - `Pembayaran PPDB`
- Arah kerja aktif berikutnya: selesaikan modul `Anggota` dulu sampai mendukung PPDB end-to-end, dengan urutan `Siswa/Guru/Staf` → `Pengaturan Web PPDB` → website publik → formulir pendaftaran → `Data Pendaftar`.
- Referensi Lotus/Skoola dari `/Users/User/Desktop/lotus` sudah diringkas di [21_lotus_reference_audit.md](21_lotus_reference_audit.md).
- Roadmap aktif untuk fokus Anggota + PPDB ada di [22_anggota_ppdb_completion_plan.md](22_anggota_ppdb_completion_plan.md).
- Halaman `Pengaturan Web` PPDB sekarang sudah aktif pada:
  - [app/Livewire/Ppdb/WebSettings.php](app/Livewire/Ppdb/WebSettings.php)
  - [app/Services/PpdbWebSettingsService.php](app/Services/PpdbWebSettingsService.php)
  - [app/Services/PpdbRegistrationService.php](app/Services/PpdbRegistrationService.php)
  - [app/Services/PpdbAnalyticsService.php](app/Services/PpdbAnalyticsService.php)
  - [app/Support/Ppdb/PpdbWebSettingDefaults.php](app/Support/Ppdb/PpdbWebSettingDefaults.php)
  - [app/Support/Ppdb/RichTextContent.php](app/Support/Ppdb/RichTextContent.php)
  - [app/Models/PpdbWebSetting.php](app/Models/PpdbWebSetting.php)
  - [app/Models/PpdbRegistration.php](app/Models/PpdbRegistration.php)
  - [app/Models/PpdbRegistrationPayment.php](app/Models/PpdbRegistrationPayment.php)
  - [app/Models/PpdbPageVisit.php](app/Models/PpdbPageVisit.php)
  - [app/Http/Controllers/Ppdb/ShowPublicWebsiteController.php](app/Http/Controllers/Ppdb/ShowPublicWebsiteController.php)
  - [app/Http/Controllers/Ppdb/PublicRegistrationController.php](app/Http/Controllers/Ppdb/PublicRegistrationController.php)
  - [app/Livewire/Ppdb/ApplicantsIndex.php](app/Livewire/Ppdb/ApplicantsIndex.php)
  - [app/Livewire/Ppdb/PaymentsIndex.php](app/Livewire/Ppdb/PaymentsIndex.php)
  - [resources/views/ppdb/web-settings.blade.php](resources/views/ppdb/web-settings.blade.php)
  - [resources/views/components/admin/rich-text-editor.blade.php](resources/views/components/admin/rich-text-editor.blade.php)
  - [resources/views/livewire/ppdb/web-settings.blade.php](resources/views/livewire/ppdb/web-settings.blade.php)
  - [resources/views/ppdb/public-register.blade.php](resources/views/ppdb/public-register.blade.php)
  - [resources/views/ppdb/public-invoice.blade.php](resources/views/ppdb/public-invoice.blade.php)
  - [resources/views/livewire/ppdb/applicants-index.blade.php](resources/views/livewire/ppdb/applicants-index.blade.php)
  - [resources/views/livewire/ppdb/payments-index.blade.php](resources/views/livewire/ppdb/payments-index.blade.php)
  - [resources/views/ppdb/public-show.blade.php](resources/views/ppdb/public-show.blade.php)
  - [resources/views/ppdb/payments/index.blade.php](resources/views/ppdb/payments/index.blade.php)
- Diskusi konsep PPDB yang sedang dikunci sebelum implementasi lanjutan sekarang dicatat di:
  - [20_ppdb_concept_blueprint.md](20_ppdb_concept_blueprint.md)
- Baseline `Pengaturan Web` PPDB yang aktif sekarang:
  - settings tersimpan per instansi pada tabel `ppdb_web_settings`
  - submit pendaftaran publik tersimpan pada tabel `ppdb_registrations`
  - pembayaran pendaftaran tersimpan sebagai ledger historis pada tabel `ppdb_registration_payments`
  - analytics kunjungan landing page tersimpan pada tabel `ppdb_page_visits`
  - default konfigurasi otomatis dibuat saat halaman dibuka pertama kali
  - route preview publik aktif pada `/ppdb-site/{institution:code}`
  - route form pendaftaran publik aktif pada `/ppdb-site/{institution:code}/pendaftaran`
  - route invoice publik aktif pada `/ppdb-site/{institution:code}/invoice/{invoice_number}` dan wajib memakai token `key`
  - route cek status publik aktif pada `/ppdb-site/{institution:code}/status` dan membaca nomor pendaftaran dari query `registration_number`
  - route publik PPDB menolak instansi nonaktif
  - submit form publik PPDB memakai rate limiter `ppdb-registration`, honeypot, dan whitelist upload `pdf/jpg/jpeg/png/webp`
  - form pendaftaran publik sekarang memakai wizard per section dengan stepper kiri sticky pada desktop, indikator langkah aktif, total langkah, dan daftar step
  - field inti bawaan sistem dan field standar `form-data-diri` digabung menjadi satu step publik `Data Diri Calon Siswa`
  - field kustom PPDB yang kategorinya cocok dengan section standar digabung ke section standar terkait; contoh kategori `Data Diri Calon Siswa` masuk ke step `Data Diri Calon Siswa`
  - langkah pertama form publik memilih pengisi: calon siswa sendiri atau orang tua/wali
  - jika orang tua/wali mengisi, form mengumpulkan nama, no HP, alamat, dan pilihan wilayah pengisi sebelum masuk ke data calon siswa
  - dropdown wilayah pengisi wali memakai open API wilayah Indonesia Emsifa di browser, dengan alamat pengisi sebagai fallback wajib bila API tidak tersedia
  - form publik memiliki step `Pembayaran`; pilihan publik saat ini `Tunai` dan `QRIS`, sedangkan opsi `Transfer Bank` dan `Virtual Account` disiapkan untuk admin/fase kanal pembayaran berikutnya
  - submit pendaftaran publik membuat nomor pendaftaran, nomor invoice, token akses invoice, dan metode pembayaran pilihan
  - tab yang sekarang sudah punya baseline isi dan interaksi penyimpanan:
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
  - baseline per tab yang sekarang aktif:
    - `Profil` menyimpan identitas instansi, kontak, PIC, status PPDB, tahun ajaran, urutan, logo, dan URL website
    - `Beranda` menyimpan alur pendaftaran per instansi dengan ilustrasi `gambar` atau `URL lottie`, urutan, status aktif/nonaktif, dan aksi `edit/hapus`; tahapan aktif Beranda menjadi sumber opsi status pendaftar dan timeline publik
    - `Jadwal` menyimpan gelombang, tanggal, kuota `global/per jalur`, biaya `semua jurusan/per jurusan`, jenis tagihan, posisi status pembayaran, dan status publikasi
    - `Status Kustom` menyimpan daftar status yang bisa disisip pada urutan tertentu dan menggeser status lain
    - `Formulir Standar` dan `Formulir Kustom` menjadi source of truth form pendaftaran publik per instansi
    - field standar yang punya master/katalog opsi dirender sebagai dropdown di form publik; pekerjaan orang tua memakai master `occupations`, pendidikan orang tua memakai `education_levels`, dan field uang memakai format Rupiah di UI tetapi tetap disimpan numeric
    - `Formulir Kustom` mendukung jenis input `Uang`
    - `Program Khusus` mengelola `jalur penerimaan`, `sistem pendidikan`, dan `jenis tagihan`
    - `Persyaratan` dan `Informasi` memakai konten fleksibel berbasis blok teks rich text/gambar; HTML konten dibatasi dan disanitasi lewat `RichTextContent` sebelum disimpan dan dirender publik
    - `Daftar Ulang` memakai referensi master `Jurusan` dan `Jenis Tagihan`, lalu tampil sebagai ringkasan biaya/data pada status publik dan detail `Data Pendaftar`
  - panel utilitas `Analitik` sekarang menampilkan ringkasan harian/bulanan dan tren kunjungan landing page PPDB
  - halaman publik PPDB sekarang menampilkan hero, alur pendaftaran, CTA ke form pendaftaran, jadwal & biaya, konten persyaratan, konten informasi, dan daftar siswa aktif tahun ajaran terkait
  - halaman admin `Data Pendaftar` sekarang sudah menampilkan daftar submit pendaftaran, nomor pendaftaran, detail isi form, ringkasan komposisi biaya, ringkasan daftar ulang, workflow status, catat pembayaran ledger, void pembayaran, dan konversi menjadi siswa aktif + kartu
  - halaman admin `Pembayaran PPDB` sekarang mengelola filter status bayar, komposisi tagihan, catat pembayaran, histori pembayaran, void pembayaran, dan sinkronisasi jurnal Finance
  - halaman invoice publik menampilkan nomor invoice, nomor pendaftaran, data pendaftar ringkas, komposisi tagihan, ringkasan bayar, dan metode pembayaran
  - pendaftar dapat mengganti metode pembayaran dari invoice selama belum ada pembayaran tercatat; setelah ada pembayaran, perubahan metode publik ditolak
  - halaman cek status publik menampilkan timeline pendaftaran berdasarkan tahapan aktif `Pengaturan Web > Beranda`, termasuk ringkasan pembayaran/invoice pada tahap pembayaran
  - tahap nonaktif pada Beranda tidak muncul sebagai opsi status admin dan tidak tampil pada timeline publik
  - audit log PPDB sekarang mencatat submit publik, update status pendaftar, pembayaran, void pembayaran, dan konversi menjadi siswa
  - modul `Akademik` sekarang punya baseline route `Ringkasan`, `Jadwal`, `Presensi`, dan `Input Presensi`; data awalnya memakai `academic_subjects`, `academic_schedules`, dan `academic_attendances` untuk jadwal mingguan, input presensi, rekap siswa, guru/staf, dan guru mapel
  - middleware global `AddSecurityHeaders` sekarang menambahkan security headers defensif; CSP masih sengaja belum enforcing sampai audit Livewire/Vite dilakukan
  - baseline code `Pengaturan Web` sekarang sudah mengikuti keputusan konsep yang dikunci di `20_ppdb_concept_blueprint.md`
- Master data staf yang aktif sekarang:
  - `staff_institutions`
  - `rank_groups`
  - `education_levels`
  - `staff_types`
- Master data guru yang aktif sekarang:
  - `teacher_types`
- Seeder lokal/dev sekarang juga menyiapkan dummy staff profile agar modul `Staf` langsung punya data contoh setelah `migrate:fresh --seed`.
- Seeder lokal/dev sekarang juga menyiapkan dummy teacher profile agar modul `Guru` langsung punya data contoh setelah `migrate:fresh --seed`.
- RBAC memakai `Spatie Laravel Permission`
- Role dan permission registry dipusatkan di:
  - [app/Enums/PermissionName.php](app/Enums/PermissionName.php)
  - [app/Enums/RoleName.php](app/Enums/RoleName.php)
  - [app/Support/RbacRegistry.php](app/Support/RbacRegistry.php)
- Navigasi modul admin dipusatkan di:
  - [app/Support/AdminNavigation.php](app/Support/AdminNavigation.php)
- Breadcrumb admin dipusatkan di:
  - [app/Support/AdminBreadcrumbs.php](app/Support/AdminBreadcrumbs.php)
  - [resources/views/components/admin/breadcrumbs.blade.php](resources/views/components/admin/breadcrumbs.blade.php)
- Default paging dan result object reusable dipusatkan di:
  - [config/cendekia.php](config/cendekia.php)
  - [app/Support/Pagination/PaginationDefaults.php](app/Support/Pagination/PaginationDefaults.php)
  - [app/Support/Results/PaginatedResult.php](app/Support/Results/PaginatedResult.php)
  - [app/Support/Results/SingleResult.php](app/Support/Results/SingleResult.php)
- API auth flow aktif dipusatkan di:
  - [app/Services/ApiAuthService.php](app/Services/ApiAuthService.php)
  - [app/Http/Middleware/ResetAuthGuards.php](app/Http/Middleware/ResetAuthGuards.php)
  - [app/Http/Middleware/EnsureActiveApiUser.php](app/Http/Middleware/EnsureActiveApiUser.php)
  - [routes/api.php](routes/api.php)
- Audit trail aktif dipisahkan dari event runtime:
  - event internal: [app/Events/ActivityOccurred.php](app/Events/ActivityOccurred.php)
  - persist audit log: [app/Listeners/PersistAuditLog.php](app/Listeners/PersistAuditLog.php)
  - sanitasi payload: [app/Services/AuditLogger.php](app/Services/AuditLogger.php)
  - tabel log: [app/Models/AuditLog.php](app/Models/AuditLog.php)

## Important Rules

- Jangan buka public registration lagi kecuali memang ada keputusan produk baru.
- Semua permission baru harus ditambahkan dulu ke [app/Support/RbacRegistry.php](app/Support/RbacRegistry.php).
- Role `admin` dan `super_admin` selalu harus menerima seluruh permission yang terdaftar di registry.
- Jika ada permission baru untuk feature baru, seeder harus tetap membuat admin punya permission tersebut otomatis.
- Semua proteksi akses harus ditegakkan di backend, bukan hanya disembunyikan di UI.
- Modul sidebar dan fitur turunannya harus mengikuti source of truth di [app/Support/AdminNavigation.php](app/Support/AdminNavigation.php).
- Modul sidebar admin harus tetap kompak dan cenderung kotak; jangan kembali ke kartu horizontal yang terlalu memanjang.
- Halaman admin harus punya breadcrumb yang konsisten di area header. Tambahkan mapping baru ke [app/Support/AdminBreadcrumbs.php](app/Support/AdminBreadcrumbs.php) saat route admin baru dibuat.
- Untuk API auth, pertahankan source of truth TTL di [config/cendekia.php](config/cendekia.php) dan `config/sanctum.php`.
- Untuk upload media, gunakan disk dari [config/cendekia.php](config/cendekia.php), jangan hardcode `public`.
- Modul Administrasi foundation aktif; baca [24_administrasi_module_blueprint.md](24_administrasi_module_blueprint.md) sebelum memperdalam Tagihan/Inventaris/Pengumuman/Donasi/Whatsapp/Buku Tamu.
- Modul Keuangan aktif sebagai fondasi transaksi awal pada route `finance.index` dan `finance.transactions.index`; jangan anggap ini transaksi finance-grade penuh karena approval, rekonsiliasi bank, dan closing period belum final.
- Pembayaran Tagihan Administrasi sudah punya ledger historis `administration_invoice_payments`, mendukung void dengan alasan, dan otomatis membentuk jurnal Keuangan; jangan kembali ke pola hapus baris atau hanya menimpa `administration_invoices.paid_amount`.
- Pembayaran PPDB sudah punya ledger historis `ppdb_registration_payments`, `payment_snapshot.components` untuk komposisi biaya, mendukung void dengan alasan, dan otomatis membentuk jurnal Keuangan; jangan kembali ke pola update manual `ppdb_registrations.paid_amount` tanpa ledger.
- Invoice publik PPDB wajib diakses dengan `invoice_access_token` melalui parameter `key`; jangan membuat halaman invoice publik yang bisa dibuka hanya dengan nomor invoice.
- Halaman cek status publik boleh memakai nomor pendaftaran, tetapi jangan mengekspos `invoice_access_token`; perubahan metode pembayaran tetap harus lewat invoice bertoken.
- Opsi workflow pendaftar diambil dari tahapan aktif `Pengaturan Web > Beranda`. Gunakan helper `PpdbRegistrationService::homepageWorkflowStatusValue()` saat perlu membuat nilai status dari item Beranda agar tetap muat di kolom `ppdb_registrations.status`.
- Metode pembayaran publik hanya boleh diubah sebelum pembayaran tercatat. Setelah `paid_amount > 0`, status `Lunas`, atau status `Gratis`, perubahan metode publik harus ditolak.
- Konten rich text PPDB publik harus lewat `App\Support\Ppdb\RichTextContent`; jangan render HTML mentah dari setting tanpa sanitizer.
- Fondasi Keuangan aktif memakai `finance_accounts`, `finance_journal_entries`, dan `finance_journal_lines`; akun default per instansi dibuat oleh `FinanceFoundationSeeder`, termasuk kas, pendapatan administrasi, pendapatan PPDB, dan beban operasional.
- Response auth API harus tetap konsisten dalam Bahasa Indonesia.
- `must_change_password` saat ini bersifat advisory. Gunakan banner atau pengingat, bukan redirect paksa ke profile.
- Jangan hidupkan lagi flow reset password berbasis token/link kecuali memang ada keputusan produk baru. Baseline aktif sekarang adalah password sementara via RabbitMQ + SMTP.
- Semua form admin harus interaktif:
  - tampilkan loading state saat submit atau action berjalan
  - cegah double submit dengan disable button saat loading
  - tampilkan feedback sukses atau error yang jelas
  - tampilkan loading overlay terpusat untuk submit form utama
- Submit form yang memakai `wire:submit` sekarang juga memicu global UI lock di level layout:
  - selama request berjalan, user tidak bisa klik modul, menu, atau aksi lain
  - global lock hanya dilepas setelah request selesai, gagal, atau halaman direload
  - jika ada form yang memang tidak boleh mengunci seluruh UI, tandai manual dengan `data-ui-lock="none"`
- Aksi destruktif atau konfirmasi di modal juga harus mengikuti rule yang sama:
  - tombol konfirmasi wajib disable saat request berjalan
  - tampilkan loading text yang jelas, bukan hanya spinner kecil
  - jika request cukup berat, tampilkan loading overlay di area modal atau panel terkait
- Untuk list/table admin yang reactive, tampilkan skeleton saat data sedang refresh agar perpindahan state lebih halus.
- Reusable primitive frontend untuk baseline ini saat ini ada di:
  - [resources/views/components/admin/loading-button.blade.php](resources/views/components/admin/loading-button.blade.php)
  - [resources/views/components/admin/loading-overlay.blade.php](resources/views/components/admin/loading-overlay.blade.php)
  - [resources/views/components/admin/table-skeleton.blade.php](resources/views/components/admin/table-skeleton.blade.php)
- Untuk master data yang form-nya panjang seperti `Staf`, gunakan halaman `create` dan `edit` terpisah dari halaman daftar.
- Untuk form staf phase 1, perlakukan `instansi`, `pangkat/golongan`, `pendidikan`, dan `jenis staff` sebagai master data.
- Untuk form guru phase 1, perlakukan `instansi`, `pangkat/golongan`, `pendidikan`, dan `jenis guru` sebagai master data.
- Untuk query list reusable, gunakan `PaginatedResult`, bukan langsung mengembalikan model collection tanpa metadata.
- Untuk query single record reusable, gunakan `SingleResult`.
- Event dan audit log diperlakukan sebagai dua layer berbeda:
  - event untuk sinyal internal sesudah transaksi commit
  - audit log untuk histori persisten yang aman dibaca admin
- Jangan simpan file upload, binary, atau base64 mentah ke audit log maupun event context.
- Update [15_initial_setup_progress.md](15_initial_setup_progress.md) dan [16_testing_documentation.md](16_testing_documentation.md) jika milestone fondasi berubah.

## Read This Code First

Kalau task menyentuh auth/user/RBAC, baca file ini dulu:

- [app/Models/User.php](app/Models/User.php)
- [app/Livewire/Forms/LoginForm.php](app/Livewire/Forms/LoginForm.php)
- [app/Http/Middleware/EnsureActiveUser.php](app/Http/Middleware/EnsureActiveUser.php)
- [app/Http/Middleware/EnsurePasswordIsChanged.php](app/Http/Middleware/EnsurePasswordIsChanged.php)
- [app/Http/Middleware/ResetAuthGuards.php](app/Http/Middleware/ResetAuthGuards.php)
- [app/Http/Middleware/EnsureActiveApiUser.php](app/Http/Middleware/EnsureActiveApiUser.php)
- [app/Services/UserManagementService.php](app/Services/UserManagementService.php)
- [app/Services/UserIdentityService.php](app/Services/UserIdentityService.php)
- [app/Services/StaffManagementService.php](app/Services/StaffManagementService.php)
- [app/Services/TeacherManagementService.php](app/Services/TeacherManagementService.php)
- [app/Services/RoleManagementService.php](app/Services/RoleManagementService.php)
- [app/Services/ApiAuthService.php](app/Services/ApiAuthService.php)
- [app/Services/AuditLogger.php](app/Services/AuditLogger.php)
- [app/Repositories/UserRepository.php](app/Repositories/UserRepository.php)
- [app/Repositories/StaffProfileRepository.php](app/Repositories/StaffProfileRepository.php)
- [app/Repositories/TeacherRepository.php](app/Repositories/TeacherRepository.php)
- [app/Repositories/RoleRepository.php](app/Repositories/RoleRepository.php)
- [app/Repositories/PermissionRepository.php](app/Repositories/PermissionRepository.php)
- [app/Repositories/AuditLogRepository.php](app/Repositories/AuditLogRepository.php)
- [database/seeders/RolesAndPermissionsSeeder.php](database/seeders/RolesAndPermissionsSeeder.php)
- [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php)
- [database/seeders/StaffDummySeeder.php](database/seeders/StaffDummySeeder.php)
- [database/seeders/TeacherMasterDataSeeder.php](database/seeders/TeacherMasterDataSeeder.php)
- [database/seeders/TeacherDummySeeder.php](database/seeders/TeacherDummySeeder.php)
- [routes/web.php](routes/web.php)
- [routes/auth.php](routes/auth.php)
- [routes/api.php](routes/api.php)

Kalau task menyentuh halaman admin user management:

- [app/Livewire/Users/Index.php](app/Livewire/Users/Index.php)
- [app/Livewire/Staff/Index.php](app/Livewire/Staff/Index.php)
- [app/Livewire/Staff/Form.php](app/Livewire/Staff/Form.php)
- [app/Livewire/Teachers/Index.php](app/Livewire/Teachers/Index.php)
- [app/Livewire/Teachers/Form.php](app/Livewire/Teachers/Form.php)
- [app/Livewire/Ppdb/WebSettings.php](app/Livewire/Ppdb/WebSettings.php)
- [app/Livewire/Roles/Index.php](app/Livewire/Roles/Index.php)
- [app/Livewire/Permissions/Index.php](app/Livewire/Permissions/Index.php)
- [app/Livewire/AuditLogs/Index.php](app/Livewire/AuditLogs/Index.php)
- [app/Services/PpdbWebSettingsService.php](app/Services/PpdbWebSettingsService.php)
- [app/Support/Ppdb/PpdbWebSettingDefaults.php](app/Support/Ppdb/PpdbWebSettingDefaults.php)
- [app/Models/PpdbWebSetting.php](app/Models/PpdbWebSetting.php)
- [resources/views/users/index.blade.php](resources/views/users/index.blade.php)
- [resources/views/staff/index.blade.php](resources/views/staff/index.blade.php)
- [resources/views/livewire/staff/index.blade.php](resources/views/livewire/staff/index.blade.php)
- [resources/views/staff/create.blade.php](resources/views/staff/create.blade.php)
- [resources/views/staff/edit.blade.php](resources/views/staff/edit.blade.php)
- [resources/views/livewire/staff/form.blade.php](resources/views/livewire/staff/form.blade.php)
- [resources/views/teachers/index.blade.php](resources/views/teachers/index.blade.php)
- [resources/views/livewire/teachers/index.blade.php](resources/views/livewire/teachers/index.blade.php)
- [resources/views/teachers/create.blade.php](resources/views/teachers/create.blade.php)
- [resources/views/teachers/edit.blade.php](resources/views/teachers/edit.blade.php)
- [resources/views/livewire/teachers/form.blade.php](resources/views/livewire/teachers/form.blade.php)
- [resources/views/ppdb/web-settings.blade.php](resources/views/ppdb/web-settings.blade.php)
- [resources/views/livewire/ppdb/web-settings.blade.php](resources/views/livewire/ppdb/web-settings.blade.php)
- [resources/views/livewire/users/index.blade.php](resources/views/livewire/users/index.blade.php)
- [resources/views/roles/index.blade.php](resources/views/roles/index.blade.php)
- [resources/views/livewire/roles/index.blade.php](resources/views/livewire/roles/index.blade.php)
- [resources/views/permissions/index.blade.php](resources/views/permissions/index.blade.php)
- [resources/views/livewire/permissions/index.blade.php](resources/views/livewire/permissions/index.blade.php)
- [resources/views/audit-logs/index.blade.php](resources/views/audit-logs/index.blade.php)
- [resources/views/livewire/audit-logs/index.blade.php](resources/views/livewire/audit-logs/index.blade.php)
- [resources/views/livewire/profile/update-profile-information-form.blade.php](resources/views/livewire/profile/update-profile-information-form.blade.php)
- [resources/views/livewire/profile/update-password-form.blade.php](resources/views/livewire/profile/update-password-form.blade.php)
- [resources/views/livewire/profile/delete-user-form.blade.php](resources/views/livewire/profile/delete-user-form.blade.php)
- [resources/views/livewire/layout/navigation.blade.php](resources/views/livewire/layout/navigation.blade.php)
- [resources/views/layouts/app.blade.php](resources/views/layouts/app.blade.php)

## Dokumen Tambahan Sesuai Kebutuhan

- Auth & baseline fondasi:
  - [14_core_foundation_prd_roadmap.md](14_core_foundation_prd_roadmap.md)
  - [18_project_start_charter.md](18_project_start_charter.md)
- Fokus aktif Anggota + PPDB:
  - [02_anggota.md](02_anggota.md)
  - [20_ppdb_concept_blueprint.md](20_ppdb_concept_blueprint.md)
  - [21_lotus_reference_audit.md](21_lotus_reference_audit.md)
  - [22_anggota_ppdb_completion_plan.md](22_anggota_ppdb_completion_plan.md)
- Struktur project:
  - [11_project_structure.md](11_project_structure.md)
  - [ARCHITECTURE_OVERVIEW.md](ARCHITECTURE_OVERVIEW.md)
- Dokumen lama yang perlu dibaca hati-hati:
  - [09_authentication.md](09_authentication.md)
  - Catatan: bagian atas file ini sudah diselaraskan dengan phase 1 aktif, tetapi beberapa bagian bawah masih merupakan catatan desain lama.

## Skill Context

Jika bekerja lewat Codex, skill utama project ini:

1. `cendekia-laravel-core`
2. `cendekia-admin-ui`
3. `planner`
4. `code-reviewer`
5. `test-driven-development`

Referensi ringkasnya ada di [17_project_skill_stack.md](17_project_skill_stack.md).

## Validation Commands

Setelah perubahan penting:

```bash
./vendor/bin/pint
php artisan test
php artisan route:list
```

Jika migration/seeder berubah:

```bash
php artisan migrate:fresh --seed
```
