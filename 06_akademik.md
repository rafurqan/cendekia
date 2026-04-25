# 06 — Modul Akademik

> **Fungsi:** Manajemen pembelajaran, presensi, dan penilaian
> **Status:** Draft
> **Last Updated:** 2025

---

## 📋 Daftar Sub-Modul

1. [Kalender Akademik](#1-kalender-akademik)
2. [Kelas & Mata Pelajaran](#2-kelas--mata-pelajaran)
3. [Presensi Harian](#3-presensi-harian)
4. [Presensi Mata Pelajaran](#4-presensi-mata-pelajaran)
5. [Presensi Kegiatan](#5-presensi-kegiatan)
6. [Tugas](#6-tugas)
7. [Nilai & Rapor](#7-nilai--rapor)

---

## 1. Kalender Akademik

### 📌 Deskripsi
Manajemen jadwal dan event penting dalam tahun ajaran.

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `academic_year_id` | UUID | FK ke tahun ajaran |
| `title` | string | Nama event/periode |
| `type` | enum | `semester_start` / `semester_end` / `holiday` / `exam` / `event` |
| `start_date` | date | |
| `end_date` | date | |
| `description` | text | |
| `is_national_holiday` | boolean | |

### ⚙️ Business Rules

- Kalender akademik terikat pada `academic_year`
- Hari libur nasional bisa di-import atau diinput manual
- Presensi harian hanya aktif pada hari sekolah (bukan libur)

### ❗ GAP / TBD

- [ ] Apakah ada fitur import kalender dari file (Excel/CSV)?
- [ ] Apakah kalender bisa dilihat oleh siswa & orang tua di mobile?

---

## 2. Kelas & Mata Pelajaran

### 📌 Deskripsi
Setup struktur kelas dan mata pelajaran sebagai fondasi modul akademik.

### 🔄 Flow Setup Awal

```
Admin setup Tahun Ajaran
    ↓
Admin buat Kelas (misal: 7A, 7B, 8A, dst)
    ↓
Admin assign Wali Kelas (guru) ke tiap kelas
    ↓
Admin buat Mata Pelajaran
    ↓
Admin assign Guru Mapel ke kelas tertentu
    ↓
Admin buat Jadwal Pelajaran (jam ke berapa, hari apa)
    ↓
Siswa di-assign ke kelas
```

### 📝 Field — Tahun Ajaran

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Contoh: `2024/2025` |
| `start_date` | date | |
| `end_date` | date | |
| `is_active` | boolean | Hanya 1 yang aktif |

### 📝 Field — Kelas

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `academic_year_id` | UUID | |
| `name` | string | Contoh: `7A` |
| `grade_level` | integer | Tingkat: 7, 8, 9 (atau 10, 11, 12) |
| `homeroom_teacher_id` | UUID | FK guru wali kelas |
| `room` | string | Ruang kelas ⚠️ TBD |
| `capacity` | integer | ⚠️ TBD |

### 📝 Field — Mata Pelajaran

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Nama mapel |
| `code` | string | Kode mapel (MTK, IPA, dll) |
| `type` | enum | `compulsory` / `elective` ⚠️ TBD |
| `credit_hours` | integer | Jumlah jam/minggu |

### 📝 Field — Jadwal Pelajaran

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `class_id` | UUID | |
| `subject_id` | UUID | |
| `teacher_id` | UUID | |
| `day` | enum | `monday`...`saturday` |
| `start_time` | time | |
| `end_time` | time | |
| `room` | string | ⚠️ TBD |

### ❗ GAP / TBD

- [ ] Apakah 1 mapel bisa diajar 2 guru berbeda di kelas berbeda?
- [ ] Apakah ada fitur generate jadwal otomatis?
- [ ] Jenjang sekolah apa? (SD/SMP/SMA/semua?) — mempengaruhi grade_level
- [ ] Apakah ada kurikulum tertentu (Merdeka Belajar)?

---

## 3. Presensi Harian

### 📌 Deskripsi
Pencatatan kehadiran siswa setiap hari (bukan per mapel).

### 🔄 Flow

```
Guru / Staf buka menu presensi harian
    ↓
Pilih kelas + tanggal (default: hari ini)
    ↓
Sistem tampilkan daftar siswa kelas tersebut
    ↓
Guru input status tiap siswa:
    ├── Hadir ✅
    ├── Sakit 🤒
    ├── Izin 📝
    └── Alpha / Tanpa Keterangan ❌
    ↓
Submit → data tersimpan
    ↓
Orang tua terima notifikasi jika anak tidak hadir (TBD)
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `class_id` | UUID | |
| `date` | date | |
| `status` | enum | `present` / `sick` / `permitted` / `absent` |
| `notes` | text | Catatan tambahan |
| `recorded_by` | UUID | FK ke user yang input |
| `recorded_at` | timestamp | |

### ⚙️ Business Rules

- Presensi harian hanya bisa diinput pada hari aktif sekolah
- Satu siswa hanya punya 1 record presensi harian per tanggal
- Edit presensi setelah submit — perlu role tertentu (admin/guru) dan batas waktu edit (TBD)
- Presensi alpha > N hari → trigger notifikasi / pelanggaran (TBD)

### ❗ GAP / TBD

- [ ] Siapa yang input presensi harian? Wali kelas? Piket? Keduanya?
- [ ] Batas waktu input presensi harian (misal: max jam 10 pagi)?
- [ ] Apakah ada QR code / RFID untuk presensi otomatis?
- [ ] Notifikasi ke orang tua — kapan dikirim? Langsung atau rekapan?
- [ ] Berapa batas alpha yang trigger peringatan?

---

## 4. Presensi Mata Pelajaran

### 📌 Deskripsi
Pencatatan kehadiran siswa per sesi mata pelajaran.

### 🔄 Flow

```
Guru masuk kelas → buka aplikasi (web/mobile)
    ↓
Sistem otomatis deteksi jadwal mapel guru hari ini (TBD)
  ATAU guru pilih manual: kelas + mapel + tanggal
    ↓
Daftar siswa tampil
    ↓
Guru input kehadiran per siswa
    ↓
Submit
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `schedule_id` | UUID | FK ke jadwal pelajaran |
| `student_id` | UUID | |
| `date` | date | |
| `status` | enum | `present` / `sick` / `permitted` / `absent` / `late` |
| `late_minutes` | integer | Jika terlambat (nullable) |
| `notes` | text | |
| `recorded_by` | UUID | |

### ⚙️ Business Rules

- Presensi mapel terikat ke jadwal (schedule_id) — tidak bisa input mapel yang tidak terjadwal hari itu
- Persentase kehadiran per mapel dihitung untuk syarat ujian (TBD)

### ❗ GAP / TBD

- [ ] Berapa % kehadiran minimal untuk bisa ikut ujian?
- [ ] Apakah presensi mapel mempengaruhi nilai?
- [ ] Jika siswa izin di presensi harian, otomatis izin di semua mapel hari itu?

---

## 5. Presensi Kegiatan

### 📌 Deskripsi
Presensi untuk kegiatan di luar KBM (ekstrakurikuler, acara sekolah, dll).

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `activity_id` | UUID | FK ke kegiatan |
| `student_id` | UUID | |
| `status` | enum | `present` / `absent` / `permitted` |
| `notes` | text | |
| `recorded_by` | UUID | |
| `date` | date | |

### ❗ GAP / TBD

- [ ] Apa saja jenis kegiatan yang ada presensinya?
- [ ] Apakah kegiatan punya jadwal rutin atau ad-hoc?
- [ ] Siapa yang bisa buat kegiatan dan input presensinya?

---

## 6. Tugas

### 📌 Deskripsi
Manajemen tugas/assignment dari guru ke siswa.

### 🔄 Flow

```
Guru buat tugas:
    ├── Judul, deskripsi, deadline
    ├── Lampiran (file) — TBD
    └── Assign ke: kelas tertentu / semua kelas yang diajar
    ↓
Siswa terima notifikasi tugas baru
    ↓
Siswa submit jawaban/file (via mobile/web)
    ↓
Guru nilai submission siswa
    ↓
Nilai masuk ke rekap nilai (opsional — TBD)
```

### 📝 Field — Tugas

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `subject_id` | UUID | |
| `class_id` | UUID | |
| `teacher_id` | UUID | |
| `title` | string | |
| `description` | text | |
| `deadline` | datetime | |
| `type` | enum | `individual` / `group` ⚠️ TBD |
| `attachment` | string | Path file (nullable) |
| `max_score` | integer | Default: 100 |
| `created_at` | timestamp | |

### 📝 Field — Submission Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `assignment_id` | UUID | |
| `student_id` | UUID | |
| `file` | string | ⚠️ TBD format |
| `notes` | text | |
| `submitted_at` | timestamp | |
| `score` | decimal | Nilai dari guru (nullable) |
| `graded_by` | UUID | |
| `graded_at` | timestamp | |
| `status` | enum | `submitted` / `graded` / `late` |

### ❗ GAP / TBD

- [ ] Apakah ada tugas kelompok? Bagaimana pengelompokan siswa?
- [ ] Format file yang diizinkan untuk submit?
- [ ] Apakah nilai tugas otomatis masuk ke komponen penilaian rapor?
- [ ] Batas submit setelah deadline (late submission)?

---

## 7. Nilai & Rapor

### 📌 Deskripsi
Sistem penilaian siswa per mata pelajaran dan pembuatan rapor.

### 🔄 Flow Penilaian

```
Guru input nilai per komponen:
    ├── Nilai Harian (NH) — rata-rata tugas + kuis
    ├── Nilai Tengah Semester (NTS / UTS)
    └── Nilai Akhir Semester (NAS / UAS)
    ↓
Sistem hitung Nilai Akhir (formula: TBD)
    ↓
Wali kelas review nilai semua mapel
    ↓
Admin / Kepala Sekolah approve
    ↓
Rapor digenerate (PDF)
    ↓
Orang tua & siswa bisa lihat rapor di mobile
```

### 📝 Field — Nilai

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `subject_id` | UUID | |
| `class_id` | UUID | |
| `academic_year_id` | UUID | |
| `semester` | integer | 1 atau 2 |
| `score_daily` | decimal | Nilai harian (rata-rata) |
| `score_mid` | decimal | NTS/UTS |
| `score_final` | decimal | NAS/UAS |
| `score_total` | decimal | Nilai akhir (calculated) |
| `grade` | string | A/B/C/D atau predikat ⚠️ TBD |
| `notes` | text | Catatan guru |
| `inputted_by` | UUID | |

### 📝 Field — Rapor

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `academic_year_id` | UUID | |
| `semester` | integer | |
| `class_id` | UUID | |
| `rank` | integer | Peringkat di kelas ⚠️ TBD |
| `total_absence_sick` | integer | |
| `total_absence_permitted` | integer | |
| `total_absence_alpha` | integer | |
| `homeroom_notes` | text | Catatan wali kelas |
| `principal_notes` | text | Catatan kepsek ⚠️ TBD |
| `generated_at` | timestamp | |
| `approved_by` | UUID | |
| `status` | enum | `draft` / `approved` / `published` |

### ⚙️ Business Rules

- Formula nilai akhir: `(NH * bobot) + (NTS * bobot) + (NAS * bobot)` → bobot TBD
- Nilai akhir di-round ke 2 desimal
- Rapor hanya bisa dipublish setelah di-approve
- Setelah published, nilai tidak bisa diubah (kecuali admin dengan alasan)
- Peringkat dihitung otomatis berdasarkan nilai rata-rata semua mapel

### ❗ GAP / TBD

- [ ] Bobot nilai: NH : NTS : NAS = ? (misal 40:30:30)
- [ ] Sistem penilaian: angka 0-100? atau A-D? atau keduanya?
- [ ] Apakah ada KKM (Kriteria Ketuntasan Minimal)?
- [ ] Kurikulum apa? Mempengaruhi struktur rapor (Merdeka Belajar vs K13)
- [ ] Apakah nilai ekskul/kesiswaan masuk rapor?
- [ ] Apakah ada catatan sikap (afektif) dan keterampilan (psikomotorik)?
- [ ] Format rapor PDF — template seperti apa?

---

## 🏗️ Struktur Tabel (Summary)

```
academic_years
  └── classes
        ├── class_students (pivot: student ↔ class)
        └── schedules
              ├── daily_attendances
              └── subject_attendances

subjects
  └── assignments
        └── assignment_submissions

student_grades (per subject per semester)
  └── report_cards (per student per semester)
```

---

## ❗ GAP SUMMARY — Modul Akademik

| Item | Status | Prioritas |
|------|--------|-----------|
| Bobot nilai (NH/NTS/NAS) | ❌ TBD | High |
| Kurikulum yang dipakai | ❌ TBD | High |
| KKM per mapel | ❌ TBD | High |
| Siapa input presensi harian | ❌ TBD | High |
| QR/RFID presensi otomatis | ❌ TBD | Medium |
| Template rapor PDF | ❌ TBD | Medium |
| Tugas kelompok | ❌ TBD | Low |
| Catatan sikap/keterampilan di rapor | ❌ TBD | Medium |