# 22 — Anggota & PPDB Completion Plan

> **Status:** Active planning draft
> **Last Updated:** 2026-04-26
> **Goal:** Selesaikan modul `Anggota` lebih dulu sampai cukup lengkap untuk mendukung PPDB, website publik, dan formulir pendaftaran.
> **Reference:** `21_lotus_reference_audit.md`, `02_anggota.md`, `20_ppdb_concept_blueprint.md`

---

## Target Akhir Fase Ini

Fase ini dianggap selesai jika Cendekia sudah punya alur berikut:

1. admin bisa mengelola data dasar anggota
2. admin bisa mengelola PPDB per instansi
3. website PPDB publik tampil layak untuk calon wali/siswa
4. calon siswa bisa mengisi formulir pendaftaran
5. admin bisa melihat, memfilter, membuka detail, dan memproses pendaftar
6. admin bisa mencatat pembayaran PPDB dasar dengan histori dan void
7. jalur publik PPDB punya limiter, validasi upload, dan audit untuk mutasi penting
8. data pendaftar siap menjadi input ke proses daftar ulang/konversi siswa

---

## Batas Fokus

### Masuk Scope

- Siswa
- Guru
- Staf
- Orang tua/wali sebagai relasi pendukung siswa/pendaftar
- PPDB Pengaturan Web
- Website PPDB publik
- Formulir Pendaftaran PPDB
- Data Pendaftar
- status pendaftaran
- dokumen persyaratan
- audit ringan untuk perubahan penting
- permission admin
- testing dan dokumentasi progress

### Belum Masuk Scope Utama

- payment gateway, approval pembayaran multi-level, dan rekonsiliasi bank
- daftar ulang otomatis menjadi siswa aktif
- alumni lengkap
- pengkinian data lengkap
- kartu pintar/top-up/limit harian
- akuntansi/tagihan luas

Area di luar scope boleh disiapkan struktur minimum, tetapi jangan dianggap selesai.

---

## Status Aktif Singkat

| Area | Status | Catatan |
|---|---|---|
| Auth/Admin shell | ACTIVE | Foundation sudah ada |
| RBAC | ACTIVE | `RbacRegistry` jadi sumber permission |
| Siswa | PARTIAL | Halaman dan service ada; perlu verifikasi end-to-end dan readiness PPDB |
| Guru | PARTIAL | Halaman dan service ada; perlu finalisasi data/account/document expectation |
| Staf | PARTIAL | Halaman dan service ada; perlu finalisasi data/account/document expectation |
| PPDB Pengaturan Web | ACTIVE | Tab utama aktif dan menjadi source of truth form/site publik |
| Website PPDB publik | ACTIVE | Route publik membaca setting instansi dan tracking kunjungan |
| Formulir Pendaftaran | ACTIVE | Submit publik menyimpan snapshot schema, data, upload, dan biaya |
| Data Pendaftar | ACTIVE | List, filter, detail snapshot, workflow, pembayaran, dan konversi aktif |
| Pembayaran PPDB | ACTIVE | Ledger pembayaran, histori, void, dan jurnal Finance aktif; gateway/approval/rekonsiliasi masih TBD |
| Daftar Ulang | TBD | Lanjut setelah pendaftar stabil |

---

## Prinsip Implementasi

- permission backend wajib, UI hiding saja tidak cukup
- copy UI pakai Bahasa Indonesia
- identifier code tetap English
- service layer menampung business logic
- Livewire component jangan jadi tempat logic berat
- form besar boleh memakai halaman create/edit terpisah
- edit kecil dalam Pengaturan Web PPDB boleh memakai modal
- public form harus tahan invalid input dan double submit
- upload file harus dibatasi tipe, ukuran, dan disk storage
- route publik untuk instansi nonaktif harus tertutup
- submit publik harus punya rate limiting dan anti-spam dasar
- mutasi status, pembayaran, void, dan konversi harus masuk audit log
- setiap milestone Anggota/PPDB update `15_initial_setup_progress.md` dan `16_testing_documentation.md`

---

## Phase 1 — Anggota Core Readiness

### Tujuan

Pastikan data anggota internal siap menjadi fondasi PPDB dan modul lanjutan.

### Task

1. Audit model dan migration `Student`, `Teacher`, `StaffProfile`, `ParentProfile`, `StudentGuardian`, dan `MemberCard`.
2. Pastikan semua CRUD Siswa/Guru/Staf punya create, edit, list, search, filter, pagination, empty state, loading state, dan validation message jelas.
3. Pastikan relasi user account ke profileable konsisten untuk staf/guru/siswa.
4. Pastikan data orang tua/wali siswa bisa dipakai ulang untuk konteks PPDB/daftar ulang.
5. Pastikan member card tidak memblokir penyelesaian Anggota.
6. Rapikan permission `view/create/update/delete` untuk anggota.
7. Jalankan targeted test untuk Staff, Teachers, Students, Seeder, RBAC.

### Acceptance Criteria

- Admin bisa CRUD Siswa/Guru/Staf tanpa error.
- Search/filter/pagination stabil.
- Data profileable tersimpan benar.
- Seeder baseline membuat master data minimal.
- Tests targeted Anggota hijau.

---

## Phase 2 — PPDB Pengaturan Web Completion

### Tujuan

Admin bisa mengatur semua konten penting website PPDB per instansi.

### Tab Wajib

1. Profil
2. Beranda
3. Jadwal
4. Formulir Standar
5. Formulir Kustom
6. Program Khusus
7. Persyaratan
8. Informasi
9. Status Kustom
10. Analitik dasar

### Task

1. Cocokkan UI tab aktif dengan konsep `20_ppdb_concept_blueprint.md`.
2. Pastikan semua data scoped per instansi.
3. Pastikan create/update item kecil memakai modal sesuai konsep.
4. Pastikan toggle aktif/tampil pakai switch, bukan checkbox mentah.
5. Pastikan upload logo/banner/ilustrasi memakai disk media Cendekia.
6. Pastikan URL website PPDB stabil per instansi.
7. Pastikan preview data public bisa dihasilkan dari setting yang sama.
8. Tambahkan/rapikan tests untuk service dan Livewire penting.

### Acceptance Criteria

- Setting per instansi tidak bercampur.
- Website publik bisa membaca seluruh konten wajib.
- Tidak ada tab penting yang hanya placeholder.
- Permission admin PPDB enforced.

---

## Phase 3 — Website PPDB Publik

### Tujuan

Calon wali/siswa melihat website PPDB yang layak, informatif, dan siap mendorong pendaftaran.

### Section MVP

1. Header instansi
2. Hero/banner PPDB
3. Status PPDB dan tahun ajaran
4. Jadwal/gelombang pendaftaran
5. Alur pendaftaran
6. Program/jalur khusus
7. Persyaratan
8. Informasi dan kontak PIC
9. CTA `Daftar Sekarang`
10. CTA `Cek Status Pendaftaran`

### Task

1. Bangun view publik responsive untuk `ppdb-site/{institution:code}`.
2. Ambil semua konten dari `PpdbWebSettingsService` dan model terkait.
3. Tampilkan fallback aman jika setting belum lengkap.
4. Catat page visit tanpa mengganggu akses halaman.
5. Pastikan CTA pendaftaran membawa konteks instansi.
6. Pastikan halaman tetap cepat dan tidak butuh login.

### Acceptance Criteria

- Halaman publik bisa dibuka tanpa login.
- Data tampil sesuai instansi.
- CTA pendaftaran bekerja.
- Tampilan mobile aman.
- Empty/fallback state tidak terlihat rusak.

---

## Phase 4 — Formulir Pendaftaran Publik

### Tujuan

Calon siswa bisa mengirim pendaftaran PPDB dari website publik.

### Struktur Form MVP

1. Data calon siswa
2. Data orang tua/wali
3. Kontak aktif
4. Asal sekolah
5. Pilihan instansi/tahun ajaran/gelombang/program
6. Upload dokumen persyaratan
7. Persetujuan data
8. Submit
9. Halaman sukses

### Task

1. Finalkan field standar dari tab `Formulir Standar`.
2. Integrasikan field custom dari tab `Formulir Kustom`.
3. Validasi field wajib berdasarkan setting admin.
4. Simpan pendaftaran via `PpdbRegistrationService`.
5. Simpan dokumen upload dengan metadata jelas.
6. Generate nomor pendaftaran unik.
7. Tampilkan success page dengan nomor pendaftaran dan arahan berikutnya.
8. Tambahkan proteksi double-submit dan rate limiting wajar.
9. Tambahkan tests public registration.

### Acceptance Criteria

- Submit valid membuat `PpdbRegistration`.
- Submit invalid menampilkan error Bahasa Indonesia.
- Nomor pendaftaran unik muncul di success state.
- Upload dokumen tersimpan di disk yang benar.
- Field custom ikut tersimpan dan terbaca admin.

---

## Phase 5 — Data Pendaftar Admin

### Tujuan

Admin bisa mengelola pendaftar setelah form publik masuk.

### Fitur MVP

- list pendaftar
- search nama/nomor pendaftaran/kontak
- filter instansi, tahun ajaran, gelombang, status, pembayaran sederhana
- detail pendaftar
- lihat dokumen persyaratan
- ubah status pendaftaran
- catatan internal
- export ringan jika mudah dilakukan

### Status Awal yang Disarankan

- `Baru`
- `Perlu Dilengkapi`
- `Diverifikasi`
- `Diterima`
- `Ditolak`
- `Mundur`

Status kustom tetap boleh menambah kebutuhan sekolah, tetapi status sistem inti harus punya mapping stabil.

### Task

1. Rapikan `ApplicantsIndex` untuk list/filter/search/pagination.
2. Tambahkan halaman atau modal detail pendaftar.
3. Tambahkan action ubah status dengan permission.
4. Tambahkan catatan internal admin.
5. Tambahkan tampilan dokumen upload.
6. Siapkan field untuk proses daftar ulang berikutnya tanpa otomatisasi dulu.
7. Tambahkan tests Data Pendaftar.

### Acceptance Criteria

- Admin bisa menemukan pendaftar cepat.
- Admin bisa membuka detail lengkap.
- Admin bisa ubah status dengan audit/log.
- Dokumen bisa dicek.
- Data siap dipakai untuk Phase Daftar Ulang.

---

## Phase 6 — Daftar Ulang Bridge

### Tujuan

Siapkan jembatan dari pendaftar diterima ke siswa aktif, tanpa memaksa otomatisasi penuh di fase awal.

### Task

1. Definisikan data minimum untuk konversi ke siswa.
2. Buat konsep review sebelum konversi.
3. Tentukan mapping pendaftar ke `students`, `parent_profiles`, `student_guardians`, dan `users` jika perlu.
4. Tentukan blocker validasi sebelum konversi.
5. Dokumentasikan gap pembayaran jika pembayaran belum selesai.

### Acceptance Criteria

- Ada alur jelas dari `Diterima` ke `Siap Daftar Ulang`.
- Belum ada klaim otomatisasi full jika belum dibangun.
- Data tidak ganda tanpa kontrol.

---

## Permission Draft

Permission final tetap ditulis di `RbacRegistry` saat implementasi.

Draft area:

- `members.students.view`
- `members.students.create`
- `members.students.update`
- `members.students.delete`
- `members.teachers.view`
- `members.teachers.create`
- `members.teachers.update`
- `members.teachers.delete`
- `members.staff.view`
- `members.staff.create`
- `members.staff.update`
- `members.staff.delete`
- `ppdb.settings.view`
- `ppdb.settings.update`
- `ppdb.applicants.view`
- `ppdb.applicants.update`
- `ppdb.applicants.verify`
- `ppdb.applicants.export`

---

## Suggested Test Gate

Jalankan targeted test dulu sebelum full suite:

```bash
php artisan test tests/Feature/Staff/StaffManagementTest.php
php artisan test tests/Feature/Teachers/TeacherManagementTest.php
php artisan test tests/Feature/Students/StudentManagementTest.php
php artisan test tests/Feature/Ppdb/PpdbWebSettingsTest.php
php artisan test tests/Feature/Ppdb/PpdbRegistrationTest.php
php artisan test tests/Feature/Database/SeederBaselineTest.php
php artisan test tests/Feature/Permissions/PermissionCatalogTest.php
```

Setelah targeted hijau:

```bash
./vendor/bin/pint
php artisan test
php artisan route:list
```

---

## Build Order yang Disarankan

1. Selesaikan verifikasi `Siswa/Guru/Staf`.
2. Rapikan permission dan navigation untuk Anggota/PPDB.
3. Selesaikan `PPDB Pengaturan Web`.
4. Bangun website PPDB publik dari data setting.
5. Bangun form pendaftaran publik.
6. Bangun detail dan workflow `Data Pendaftar`.
7. Dokumentasikan bridge daftar ulang.
8. Lanjut daftar ulang, kwitansi/export PPDB, dan modul lain.

---

## Definition of Done Fase Anggota + PPDB

- Docs `15` dan `16` diperbarui.
- Semua route admin penting terdaftar dan permission-protected.
- Semua route publik PPDB bisa dibuka tanpa login.
- Admin dapat mengelola setting PPDB per instansi.
- Calon siswa dapat submit form pendaftaran.
- Admin dapat memproses pendaftar.
- Tests targeted hijau.
- Gaps yang belum selesai ditandai `TBD`, bukan disebut complete.
