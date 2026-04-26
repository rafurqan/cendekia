# 02 — Modul Anggota (Member Management)

> **Fungsi:** Manajemen semua user dalam sistem
> **Status:** Draft
> **Last Updated:** 2026-04-22

> **Catatan implementasi phase 1:** Fondasi akun sudah disiapkan dengan relasi polymorph `users.profileable`. Artinya akun login di `users` sekarang sudah bisa diarahkan ke profil domain `staff_profiles`, `teachers`, `students`, atau `parent_profiles`. Implementasi CRUD lengkap modul anggota masih menyusul.

---

## 📋 Daftar Sub-Modul

1. [PPDB (Penerimaan Peserta Didik Baru)](#1-ppdb)
2. [Siswa](#2-siswa)
3. [Guru](#3-guru)
4. [Staf](#4-staf)
5. [Daftar Ulang](#5-daftar-ulang)
6. [Alumni](#6-alumni)
7. [Pengkinian Data](#7-pengkinian-data)

---

## 1. PPDB

### 📌 Deskripsi
Proses pendaftaran siswa baru dari publik (tanpa login) hingga menjadi siswa aktif di sistem.

> **Catatan dokumentasi 2026-04-26:** Detail konsep PPDB sekarang dikunci bertahap terlebih dahulu sebelum implementasi final dilanjutkan. Untuk source pembahasan yang lebih baru, lihat [20_ppdb_concept_blueprint.md](20_ppdb_concept_blueprint.md). Area `Pengaturan Web`, website publik, form pendaftaran, data pendaftar, dan pembayaran PPDB operasional dasar sudah mengikuti keputusan dokumentasi; payment gateway, approval, dan rekonsiliasi masih TBD.

### 🔄 Flow Utama

```
[Public] Akses halaman PPDB (tanpa login)
    ↓
Isi form pendaftaran
    ↓
Submit → Sistem buat record pendaftar + nomor pendaftaran
    ↓
[Admin/Staff] Menerima notifikasi pendaftar baru
    ↓
Admin review data pendaftar
    ↓
    ├── Lulus seleksi → Status: ACCEPTED
    │       ↓
    │   Admin input data lengkap siswa
    │       ↓
    │   Sistem buat akun user (siswa)
    │       ↓
    │   Siswa dapat kredensial login (email/notif)
    │       ↓
    │   Siswa ditempatkan ke kelas → AKTIF
    │
    └── Tidak lulus → Status: REJECTED
            ↓
        Notifikasi ke pendaftar (email/WA)
```

### 📝 Field Pendaftaran (Form Publik)

| Field | Tipe | Required | Keterangan |
|-------|------|----------|------------|
| `full_name` | string | ✅ | Nama lengkap calon siswa |
| `birth_date` | date | ✅ | Tanggal lahir |
| `birth_place` | string | ✅ | Tempat lahir |
| `gender` | enum (male/female) | ✅ | |
| `religion` | string | ✅ | |
| `address` | text | ✅ | Alamat lengkap |
| `phone` | string | ✅ | No HP aktif |
| `email` | string | ⚠️ | Opsional atau wajib? TBD |
| `parent_name` | string | ✅ | Nama orang tua/wali |
| `parent_phone` | string | ✅ | |
| `parent_job` | string | ⚠️ | TBD |
| `previous_school` | string | ✅ | Asal sekolah |
| `grade_applying` | string | ✅ | Kelas yang dituju |
| `academic_year` | string | ✅ | Tahun ajaran |
| `documents` | file[] | ⚠️ | Upload dokumen (ijazah, KK, dll) — TBD format |
| `registration_fee_paid` | boolean | ⚠️ | Apakah ada biaya pendaftaran? TBD |

### 📝 Field Sistem (Auto-generated)

| Field | Keterangan |
|-------|------------|
| `registration_number` | Nomor pendaftaran unik (auto) |
| `status` | `pending` / `accepted` / `rejected` / `waiting_list` |
| `registered_at` | Timestamp pendaftaran |
| `reviewed_by` | UUID admin yang review |
| `reviewed_at` | Timestamp review |
| `notes` | Catatan admin |

### ⚙️ Business Rules

- Nomor pendaftaran di-generate otomatis (format: `PPDB-{YEAR}-{SEQUENCE}`)
- Satu email/phone hanya bisa daftar 1x per tahun ajaran
- Setelah `ACCEPTED`, sistem otomatis buat record di tabel `students` dan `users`
- Akun siswa default password = tanggal lahir atau nomor pendaftaran (TBD)
- Jika `REJECTED`, data pendaftar tetap tersimpan (tidak dihapus)

### ❗ GAP / TBD

- [ ] Flow pembayaran detail, upload bukti bayar, dan integrasi kanal pembayaran
- [ ] Format dokumen yang di-upload (PDF only? maks ukuran?)
- [ ] Apakah ada gelombang pendaftaran (Gelombang 1, 2, dst)?
- [ ] Notifikasi via apa? Email? WhatsApp? Keduanya?
- [ ] Apakah ada tes/wawancara sebelum diterima?
- [ ] Waiting list — ada atau tidak?

---

## 2. Siswa

### 📌 Deskripsi
Data master siswa aktif dalam sistem.

### 🔄 Flow Utama

```
Siswa masuk sistem dari:
    ├── PPDB (accepted) → otomatis
    └── Import manual (siswa lama/pindahan) → admin input

Siswa aktif → bisa ikut:
    ├── Presensi
    ├── Nilai / Rapor
    ├── Keuangan (tagihan)
    ├── Kartu siswa
    └── Kesiswaan (pelanggaran, prestasi, dll)

Siswa lulus / keluar → Status: ALUMNI / INACTIVE
```

### 📝 Field Data Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | Primary key |
| `user_id` | UUID | FK ke tabel users |
| `nis` | string | Nomor Induk Siswa (unik) |
| `nisn` | string | Nomor Induk Siswa Nasional |
| `full_name` | string | |
| `birth_date` | date | |
| `birth_place` | string | |
| `gender` | enum | |
| `religion` | string | |
| `address` | text | |
| `phone` | string | |
| `email` | string | |
| `photo` | string | Path foto |
| `blood_type` | string | ⚠️ TBD |
| `status` | enum | `active` / `inactive` / `alumni` / `transferred` |
| `entry_year` | year | Tahun masuk |
| `graduation_year` | year | ⚠️ nullable |
| `class_id` | UUID | FK ke kelas aktif |
| `ppdb_id` | UUID | FK ke pendaftaran (nullable jika import) |
| `created_at` | timestamp | |
| `updated_at` | timestamp | |

### 📝 Data Orang Tua / Wali (Relasi)

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | FK |
| `user_id` | UUID | FK ke users (untuk login orang tua) |
| `full_name` | string | |
| `relation` | enum | `father` / `mother` / `guardian` |
| `phone` | string | |
| `email` | string | |
| `job` | string | ⚠️ TBD |
| `address` | text | ⚠️ Sama dengan siswa atau beda? |

### ⚙️ Business Rules

- NIS di-generate otomatis oleh sistem (format TBD)
- NISN diisi manual oleh admin (dari Dapodik)
- Satu siswa bisa punya 2 orang tua + 1 wali (max 3 relasi)
- Orang tua memiliki akun login terpisah (user role: `parent`)
- Pindah kelas tidak mengubah `class_id` lama — ada history kelas

### ❗ GAP / TBD

- [ ] Format NIS? (contoh: `2024001`)
- [ ] Apakah ada field khusus untuk siswa berkebutuhan khusus?
- [ ] History pindah kelas — disimpan di tabel terpisah?
- [ ] Foto siswa — storage lokal atau cloud (S3)?
- [ ] Apakah NISN wajib saat input pertama?

---

## 3. Guru

### 📌 Deskripsi
Data master guru/pengajar.

> **Implementasi phase 1 yang sudah aktif:** Halaman `Data Guru` dasar sudah tersedia. Untuk kebutuhan form awal, `instansi`, `pangkat/golongan`, `pendidikan`, dan `jenis guru` sudah dipisahkan sebagai master data. `jabatan struktural` dan `jabatan fungsional` masih disimpan sebagai field bebas. Create dan edit guru sekarang dibuka di halaman terpisah dari daftar agar alur input lebih fokus.

### 🔄 Flow Utama

```
Admin tambah data guru (manual)
    ↓
Sistem buat akun user (role: teacher)
    ↓
Guru di-assign ke:
    ├── Mata pelajaran (bisa lebih dari 1)
    ├── Kelas (wali kelas) — opsional
    └── Kegiatan ekstrakurikuler — opsional
```

### 📝 Field Data Guru

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `user_id` | UUID | FK ke users |
| `nip` | string | Nomor Induk Pegawai (nullable jika honorer) |
| `full_name` | string | |
| `birth_date` | date | |
| `gender` | enum | |
| `religion` | string | |
| `address` | text | |
| `phone` | string | |
| `email` | string | |
| `photo` | string | |
| `education_level` | string | S1, S2, dll |
| `major` | string | Jurusan pendidikan |
| `employee_type` | enum | `permanent` / `honorary` / `contract` |
| `start_date` | date | Tanggal mulai tugas |
| `status` | enum | `active` / `inactive` / `suspended` |
| `is_homeroom_teacher` | boolean | Wali kelas? |
| `homeroom_class_id` | UUID | FK ke kelas (nullable) |

### 🧱 Field Phase 1 Yang Sudah Aktif

| Field | Status Implementasi |
|-------|---------------------|
| `institution_id` | ✅ Master data `staff_institutions` |
| `identity_number` | ✅ |
| `full_name` | ✅ |
| `employee_number` | ✅ |
| `birth_place` | ✅ |
| `birth_date` | ✅ |
| `gender` | ✅ |
| `address` | ✅ |
| `email` | ✅ |
| `phone` | ✅ |
| `start_date` | ✅ |
| `rank_group_id` | ✅ Master data `rank_groups` |
| `structural_position` | ✅ |
| `functional_position` | ✅ |
| `education_level_id` | ✅ Master data `education_levels` |
| `nuptk` | ✅ |
| `teacher_type_id` | ✅ Master data `teacher_types` |
| `card_number` | ✅ |
| `card_uid` | ✅ |
| `photo_path` | ✅ |

### ❗ GAP / TBD

- [ ] Apakah ada data sertifikasi guru?
- [ ] Apakah guru bisa mengajar di lebih dari 1 kelas yang sama mapelnya?
- [ ] Gaji / payroll — masuk scope atau tidak?

---

## 4. Staf

### 📌 Deskripsi
Data master staf non-guru (TU, kebersihan, keamanan, dll).

> **Implementasi phase 1 yang sudah aktif:** Halaman `Data Staf` dasar sudah tersedia. Untuk kebutuhan form awal, `instansi`, `pangkat/golongan`, `pendidikan`, dan `jenis staff` sudah dipisahkan sebagai master data. `jabatan struktural` dan `jabatan fungsional` masih disimpan sebagai field bebas. Create dan edit staf sekarang dibuka di halaman terpisah dari daftar agar alur input lebih fokus.

### 📝 Field Data Staf

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `user_id` | UUID | Relasi akun login masih opsional via polymorph `users.profileable` |
| `institution_id` | UUID | FK ke master `staff_institutions` |
| `identity_number` | string | No identitas / NIK |
| `full_name` | string | |
| `employee_number` | string | No induk staf |
| `birth_place` | string | Tempat lahir |
| `birth_date` | date | Tanggal lahir |
| `gender` | enum | `male` / `female` |
| `address` | text | Alamat lengkap |
| `rank_group_id` | UUID | FK ke master `rank_groups` |
| `structural_position` | string | Jabatan struktural |
| `functional_position` | string | Jabatan fungsional |
| `education_level_id` | UUID | FK ke master `education_levels` |
| `nuptk` | string | |
| `staff_type_id` | UUID | FK ke master `staff_types` |
| `phone` | string | |
| `email` | string | |
| `join_date` | date | |
| `status` | enum | `active` / `inactive` |
| `card_number` | string | Nomor kartu |
| `card_uid` | string | UID kartu |
| `photo_path` | string | Path foto profil |

### ❗ GAP / TBD

- [ ] Apakah akun login staf wajib dibuat bersamaan dengan master data, atau tetap opsional?
- [ ] Apakah perlu master data terpisah untuk jabatan struktural dan jabatan fungsional?

---

## 5. Daftar Ulang

### 📌 Deskripsi
Proses konfirmasi siswa aktif untuk melanjutkan ke tahun ajaran berikutnya.

### 🔄 Flow Utama

```
Admin buka periode daftar ulang
    ↓
Sistem generate daftar siswa aktif yang wajib daftar ulang
    ↓
Orang tua / siswa konfirmasi (via web/mobile) atau
Admin konfirmasi manual
    ↓
    ├── Daftar ulang → Status tetap ACTIVE, naik kelas
    └── Tidak daftar ulang → Status: INACTIVE / TRANSFERRED
```

### ❗ GAP / TBD

- [ ] Apakah ada biaya daftar ulang? Flow pembayaran?
- [ ] Apakah ada dokumen yang perlu di-upload saat daftar ulang?
- [ ] Naik kelas — apakah otomatis atau manual per siswa?
- [ ] Bagaimana dengan siswa yang tinggal kelas?

---

## 6. Alumni

### 📌 Deskripsi
Data siswa yang sudah lulus.

### 🔄 Flow

```
Siswa kelas akhir → Admin set status: ALUMNI
    ↓
Data siswa pindah ke segmen alumni
    ↓
Akun login siswa dinonaktifkan (atau tetap aktif? TBD)
```

### ❗ GAP / TBD

- [ ] Apakah alumni bisa login ke sistem?
- [ ] Data apa saja yang ditampilkan untuk alumni?
- [ ] Apakah ada fitur alumni network / direktori alumni?

---

## 7. Pengkinian Data

### 📌 Deskripsi
Proses update data diri oleh siswa/guru/orang tua.

### 🔄 Flow

```
User login → akses profil
    ↓
Edit data yang diizinkan (terbatas)
    ↓
Submit → Perlu approval admin? (TBD)
    ↓
Data terupdate
```

### ❗ GAP / TBD

- [ ] Field apa saja yang boleh diubah sendiri oleh user?
- [ ] Apakah perubahan data perlu approval admin?
- [ ] Apakah ada notifikasi ke admin saat data diubah?

---

## 🏗️ Struktur Tabel (Summary)

```
users
  ├── students (1:1)
  │     └── student_parents (1:many)
  ├── teachers (1:1)
  └── staff (1:1)

ppdb_registrations
  └── → students (setelah accepted)
```

---

## ❗ GAP SUMMARY — Modul Anggota

| Item | Status | Prioritas |
|------|--------|-----------|
| Format NIS auto-generate | ❌ TBD | High |
| Flow biaya PPDB | ❌ TBD | High |
| Notifikasi PPDB (email/WA) | ❌ TBD | Medium |
| Upload dokumen PPDB | ❌ TBD | Medium |
| Daftar ulang + naik kelas flow | ❌ TBD | High |
| Approval pengkinian data | ❌ TBD | Medium |
| Alumni akses sistem | ❌ TBD | Low |
