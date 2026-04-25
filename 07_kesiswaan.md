# 07 — Modul Kesiswaan

> **Fungsi:** Manajemen aktivitas siswa non-akademik
> **Status:** Draft — banyak flow yang belum dikonfirmasi
> **Last Updated:** 2025

---

## 📋 Daftar Sub-Modul

1. [Progres Kegiatan](#1-progres-kegiatan)
2. [Prestasi](#2-prestasi)
3. [Pelanggaran](#3-pelanggaran)
4. [Perizinan](#4-perizinan)
5. [Kesehatan](#5-kesehatan)
6. [Kunjungan](#6-kunjungan)
7. [Perundungan (Anti-Bullying)](#7-perundungan-anti-bullying)
8. [Tahfidz](#8-tahfidz)

---

## 1. Progres Kegiatan

### 📌 Deskripsi
Tracking keikutsertaan dan perkembangan siswa dalam kegiatan ekstrakurikuler.

### 🔄 Flow

```
Admin / Guru buat kegiatan (ekskul, dll)
    ↓
Siswa didaftarkan ke kegiatan
    ↓
Pembina input progres/catatan per siswa per periode
    ↓
Progres bisa dilihat siswa & orang tua di mobile
```

### 📝 Field — Kegiatan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Nama kegiatan / ekskul |
| `type` | enum | `extracurricular` / `event` / `program` ⚠️ TBD |
| `description` | text | |
| `schedule` | string | Jadwal kegiatan (teks bebas atau structured? TBD) |
| `coordinator_id` | UUID | FK ke guru/staf |
| `is_active` | boolean | |

### 📝 Field — Progres Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `activity_id` | UUID | |
| `student_id` | UUID | |
| `period` | string | Bulan/semester ⚠️ TBD |
| `notes` | text | Catatan pembina |
| `grade` | string | Penilaian ⚠️ TBD formatnya |
| `recorded_by` | UUID | |

### ❗ GAP / TBD

- [ ] Apakah progres dinilai dengan angka atau deskriptif?
- [ ] Apakah ada batasan jumlah ekskul per siswa?
- [ ] Apakah ekskul masuk rapor akademik?

---

## 2. Prestasi

### 📌 Deskripsi
Pencatatan prestasi siswa (akademik maupun non-akademik).

### 🔄 Flow

```
Guru / Admin input prestasi siswa
    ↓
Isi detail: jenis, tingkat, hasil
    ↓
Upload bukti / sertifikat (TBD)
    ↓
Prestasi tampil di profil siswa
    ↓
Bisa dilihat orang tua di mobile
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `title` | string | Nama lomba / prestasi |
| `type` | enum | `academic` / `non_academic` / `sport` / `art` / `other` |
| `level` | enum | `school` / `district` / `city` / `province` / `national` / `international` |
| `achievement` | enum | `1st` / `2nd` / `3rd` / `participant` / `other` |
| `date` | date | Tanggal prestasi |
| `organizer` | string | Penyelenggara |
| `certificate` | string | Path file sertifikat |
| `notes` | text | |
| `recorded_by` | UUID | |

### ❗ GAP / TBD

- [ ] Apakah prestasi bisa diajukan sendiri oleh siswa atau harus guru yang input?
- [ ] Apakah ada verifikasi/approval prestasi?

---

## 3. Pelanggaran

### 📌 Deskripsi
Pencatatan pelanggaran tata tertib siswa beserta sanksi.

### 🔄 Flow

```
Guru / BK temukan/terima laporan pelanggaran
    ↓
Input pelanggaran:
    ├── Pilih kategori pelanggaran
    ├── Pilih siswa
    └── Deskripsi kejadian
    ↓
Sistem hitung poin pelanggaran (jika ada sistem poin)
    ↓
Tentukan sanksi
    ↓
    ├── Poin < threshold → Peringatan
    ├── Poin >= threshold 1 → Panggil orang tua
    └── Poin >= threshold 2 → Skorsing / DO
    ↓
Notifikasi ke orang tua
    ↓
Orang tua / siswa tanda tangan (TBD — digital?)
    ↓
Record ditutup / resolved
```

### 📝 Field — Kategori Pelanggaran

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Nama pelanggaran |
| `category` | enum | `light` / `medium` / `heavy` |
| `points` | integer | Poin pelanggaran |
| `default_sanction` | text | Sanksi default |

### 📝 Field — Pelanggaran Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `violation_category_id` | UUID | |
| `description` | text | Deskripsi kejadian |
| `date` | date | |
| `location` | string | ⚠️ TBD |
| `sanction` | text | Sanksi yang diberikan |
| `sanction_type` | enum | `warning` / `parent_call` / `suspension` / `expelled` ⚠️ TBD |
| `status` | enum | `open` / `resolved` |
| `reported_by` | UUID | |
| `resolved_at` | timestamp | |
| `notes` | text | |

### ⚙️ Business Rules

- Total poin pelanggaran per siswa terakumulasi per tahun ajaran
- Threshold poin dikonfigurasi oleh admin (TBD)
- Notifikasi otomatis ke orang tua saat ada pelanggaran baru

### ❗ GAP / TBD

- [ ] Apakah pakai sistem poin? Berapa threshold-nya?
- [ ] Apakah ada fitur tanda tangan digital (orang tua)?
- [ ] Apakah poin reset setiap tahun ajaran?
- [ ] Apakah pelanggaran masuk ke rapor?

---

## 4. Perizinan

### 📌 Deskripsi
Manajemen izin siswa (tidak hadir, keluar saat jam sekolah, dll).

### 🔄 Flow

```
Orang tua / Siswa ajukan izin (via mobile/web)
    ↓
Input: alasan, tanggal, durasi, jenis izin
    ↓
Guru / Admin verifikasi
    ↓
    ├── Approved → presensi otomatis diisi "izin"
    └── Rejected → siswa tetap harus hadir
    ↓
Notifikasi ke pengaju
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `type` | enum | `sick` / `permission` / `leave` |
| `start_date` | date | |
| `end_date` | date | |
| `reason` | text | |
| `attachment` | string | Surat dokter, dll (nullable) |
| `status` | enum | `pending` / `approved` / `rejected` |
| `reviewed_by` | UUID | |
| `reviewed_at` | timestamp | |
| `notes` | text | |
| `submitted_by` | UUID | Orang tua atau siswa |

### ❗ GAP / TBD

- [ ] Apakah izin bisa diajukan via WhatsApp atau harus via app?
- [ ] Siapa yang approve izin? Wali kelas? BK? Admin?
- [ ] Apakah izin yang approved otomatis update presensi?
- [ ] Berapa batas hari izin yang diizinkan per semester?

---

## 5. Kesehatan

### 📌 Deskripsi
Riwayat kesehatan dan kunjungan UKS siswa.

### 📝 Field — Riwayat Kesehatan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `date` | date | |
| `complaint` | text | Keluhan |
| `diagnosis` | text | Diagnosa petugas UKS |
| `treatment` | text | Penanganan |
| `referred` | boolean | Dirujuk ke RS? |
| `referred_to` | string | Nama RS/klinik |
| `recorded_by` | UUID | Petugas UKS |

### 📝 Field — Data Kesehatan Dasar Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `student_id` | UUID | |
| `blood_type` | string | |
| `height` | decimal | cm |
| `weight` | decimal | kg |
| `allergies` | text | |
| `medical_history` | text | Riwayat penyakit |
| `emergency_contact` | string | Kontak darurat |
| `last_measured_at` | date | |

### ❗ GAP / TBD

- [ ] Apakah ada pemeriksaan kesehatan berkala (IMT, dll)?
- [ ] Apakah orang tua bisa melihat riwayat UKS di mobile?
- [ ] Siapa yang input data kesehatan? Petugas UKS saja?

---

## 6. Kunjungan

### 📌 Deskripsi
Buku tamu / log kunjungan tamu ke sekolah. (Atau: kunjungan guru ke rumah siswa? TBD)

### ❗ GAP / TBD

- [ ] Kunjungan yang dimaksud: tamu datang ke sekolah atau kunjungan rumah oleh guru?
- [ ] Atau keduanya?
- [ ] Jika tamu: siapa yang dicatat? Tujuan kunjungan?
- [ ] Jika kunjungan rumah: siapa yang input? Hasil kunjungan?

> ⚠️ **Perlu klarifikasi sebelum bisa dibuat flow-nya**

---

## 7. Perundungan (Anti-Bullying)

### 📌 Deskripsi
Sistem pelaporan dan penanganan kasus perundungan/bullying.

### 🔄 Flow

```
Siswa / Orang tua / Guru lapor kasus bullying
    ↓
Input: pelaku, korban, deskripsi, tanggal, saksi
    ↓
BK / Admin menerima laporan
    ↓
Investigasi
    ↓
Penanganan:
    ├── Mediasi
    ├── Sanksi ke pelaku (terhubung ke modul Pelanggaran)
    └── Pendampingan korban
    ↓
Status: resolved / ongoing
    ↓
Laporan tersimpan (rahasia — akses terbatas)
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `reporter_id` | UUID | Bisa anonim? TBD |
| `reporter_type` | enum | `student` / `parent` / `teacher` / `anonymous` |
| `victim_student_id` | UUID | |
| `perpetrator_student_id` | UUID | Nullable (jika belum diketahui) |
| `type` | enum | `physical` / `verbal` / `cyberbullying` / `social` |
| `description` | text | |
| `date` | date | |
| `status` | enum | `reported` / `investigating` / `resolved` |
| `handled_by` | UUID | BK / Admin |
| `resolution` | text | |
| `is_confidential` | boolean | Default: true |

### ❗ GAP / TBD

- [ ] Apakah laporan bisa anonim?
- [ ] Siapa saja yang bisa melihat laporan bullying? (sangat sensitif)
- [ ] Apakah ada integrasi dengan modul pelanggaran untuk pelaku?

---

## 8. Tahfidz

### 📌 Deskripsi
Tracking hafalan Al-Qur'an siswa (khusus sekolah Islam).

### 🔄 Flow

```
Guru Tahfidz buka sesi setoran hafalan
    ↓
Siswa setoran hafalan (tatap muka)
    ↓
Guru input:
    ├── Surah + ayat yang disetorkan
    ├── Kualitas hafalan (nilai/predikat)
    └── Catatan
    ↓
Progress hafalan siswa terupdate
    ↓
Siswa & orang tua bisa lihat progress di mobile
```

### 📝 Field — Target Hafalan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `academic_year_id` | UUID | |
| `grade_level` | integer | |
| `target_surah_from` | string | |
| `target_surah_to` | string | |
| `target_description` | text | |

### 📝 Field — Progress Hafalan Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `surah` | string | Nama/nomor surah |
| `ayat_from` | integer | |
| `ayat_to` | integer | |
| `type` | enum | `ziyadah` (hafalan baru) / `murojaah` (muraja'ah) |
| `quality` | enum | `mumtaz` / `jayyid_jiddan` / `jayyid` / `maqbul` ⚠️ TBD |
| `notes` | text | |
| `date` | date | |
| `recorded_by` | UUID | Guru tahfidz |

### ❗ GAP / TBD

- [ ] Apakah sistem tahfidz ini opsional (hanya untuk sekolah Islam)?
- [ ] Apakah ada target hafalan per kelas per semester?
- [ ] Apakah nilai tahfidz masuk rapor?
- [ ] Sistem penilaian tahfidz (predikat/angka)?

---

## 🏗️ Struktur Tabel (Summary)

```
activities
  └── activity_students (pivot)
  └── activity_progresses

student_achievements
student_violations
  └── violation_categories
student_permits
student_health_records
student_health_profiles
bullying_reports
tahfidz_targets
tahfidz_progresses
```

---

## ❗ GAP SUMMARY — Modul Kesiswaan

| Item | Status | Prioritas |
|------|--------|-----------|
| Sistem poin pelanggaran (threshold) | ❌ TBD | High |
| Siapa approve perizinan | ❌ TBD | High |
| Perizinan → auto update presensi | ❌ TBD | High |
| Definisi "kunjungan" | ❌ TBD | High |
| Laporan bullying anonim? | ❌ TBD | Medium |
| Tahfidz masuk rapor? | ❌ TBD | Medium |
| Target hafalan per kelas | ❌ TBD | Medium |
| Prestasi perlu approval? | ❌ TBD | Low |