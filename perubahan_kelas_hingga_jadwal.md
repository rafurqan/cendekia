# PRD v2 — Modul Akademik (Mata Pelajaran → Kelas → Jadwal → Siswa)

> Konteks: Sistem informasi sekolah multi-instansi di bawah satu yayasan (SD/SMP/SMA). PostgreSQL, PK **UUIDv7**, tabel/kolom **EN snake_case**, isi & label UI **Bahasa Indonesia** (istilah Kemendikbud). Dokumen ini adalah versi 2 — sudah memasukkan keputusan: kurikulum (1), team teaching (2), wali kelas profesional (5), dan opsi auto-promote (6). Mapel gabungan lintas rombel (3) dan pilihan mapel per siswa (4) di-defer.
>
> **Changelog v2 vs v1**
> - **+** Bab konfigurasi kurikulum (`curriculums`) yang bisa berganti per `academic_period` (mid-year switch didukung).
> - **+** Team teaching: `teaching_assignments` kini punya pivot `teaching_assignment_teachers` (multi-guru per mapel-kelas) dengan role.
> - **+** Wali kelas via pivot `homeroom_assignments` (PRIMARY + CO_HOMEROOM, masa berlaku berbasis tanggal).
> - **+** Opsi *Class Promotion* dengan dry-run / review sebelum commit.
> - **+** Bab 11 UI/UX deskriptif per layar.

---

## 1. Tujuan & Non-Goals

### 1.1 Tujuan
1. Merapikan model data: **Curriculum → Subject → SubjectOffering → Class → Enrollment → TeachingAssignment → Schedule** sehingga siswa dapat melihat jadwal secara konsisten.
2. Konfigurasi periode akademik general: `YEARLY` atau `SEMESTER` (per instansi), serta dukungan **ganti kurikulum di tengah tahun ajaran**.
3. Mengikuti istilah/struktur standar Indonesia (Tingkat, Rombel, Jurusan/Peminatan, JP, Wali Kelas, Mapel Wajib/Pilihan/Mulok, Kurikulum Merdeka/K13).
4. Blueprint yang cukup eksplisit untuk dieksekusi AI agent (entitas, field, constraint, flow, acceptance criteria, UI).

### 1.2 Non-Goals
- Nilai/rapor, presensi, PPDB, keuangan/SPP.
- Auto-timetabling generator (struktur datanya saja).
- Mapel gabungan lintas rombel (peminatan campuran) — **defer**.
- Pilihan mapel per siswa ala Kurikulum Merdeka penuh (`student_subject_choices`) — **defer**.
- Hak akses/role detail.

---

## 2. Prinsip Desain Konfigurasi

| Prinsip | Implementasi |
|---|---|
| **Multi-instansi** | Hampir semua entitas akademik diikat ke `institution_id`. Mapel SD ≠ Mapel SMP. |
| **General period** | `institutions.academic_term_mode` ∈ {`YEARLY`,`SEMESTER`}. Entitas time-bound mengacu **tunggal** ke `academic_period_id`. |
| **Curriculum-aware** | Kurikulum di-bind ke `academic_period` (bukan ke `academic_year`) supaya bisa ganti di tengah tahun. Penawaran mapel (`subject_offerings`) ikut kurikulum. |
| **Time-bound vs master** | **Master**: subjects, grade_levels, majors, time_slots, rooms, curriculums. **Time-bound**: classes, enrollments, teaching_assignments, schedules, homeroom_assignments. |
| **Soft delete & audit** | Semua tabel: `created_at`, `updated_at`, `deleted_at` (nullable). |
| **UUIDv7** | Semua PK `id uuid` default `uuidv7()`. |
| **Naming** | Tabel `snake_case` jamak EN. FK `<entity>_id`. Enum pakai `text + CHECK`. |
| **Profesionalitas data jabatan** | Jabatan/penugasan (wali kelas, pengampu) selalu pakai pivot dengan `start_date`/`end_date`/`status` agar sejarah tercatat dan bisa diaudit. |

---

## 3. Daftar Entitas (Final v2)

```
foundations  [existing]
└── institutions  [existing + config]
    ├── academic_years
    │   └── academic_terms (jika SEMESTER)
    │       ↳ academic_periods  ← entitas waktu terpadu
    ├── curriculums  [master]
    │   └── institution_curriculum_versions  [binding institution ↔ curriculum]
    ├── grade_levels  [master]
    ├── majors  [master, opsional]
    ├── subjects  [master per instansi]
    │   └── subject_offerings  [(subject × curriculum × grade × major × period?)]
    ├── time_slots  [master]
    ├── rooms  [master]
    └── classes  [time-bound, per period]
        ├── homeroom_assignments  [pivot wali kelas]
        ├── class_enrollments  [siswa]
        ├── teaching_assignments  [class × subject]
        │   └── teaching_assignment_teachers  [pivot multi-guru]
        └── schedule_entries  [slot × assignment]
```

---

## 4. Spesifikasi Tabel

> Setiap tabel diasumsikan punya `id (uuidv7)`, `created_at`, `updated_at`, `deleted_at`. FK default `ON UPDATE CASCADE ON DELETE RESTRICT`.

### 4.1 `institutions` (existing — tambahkan kolom)
| Kolom | Tipe | Catatan |
|---|---|---|
| `foundation_id` | uuid | FK |
| `code`, `name` | text | |
| `level` | text CHECK in (`SD`,`SMP`,`SMA`,`SMK`,`MI`,`MTS`,`MA`) | jenjang |
| `academic_term_mode` | text CHECK (`YEARLY`,`SEMESTER`) default `SEMESTER` | |
| `terms_per_year` | smallint default 2 | dipakai jika `SEMESTER` |
| `has_majors` | boolean default false | |
| `default_curriculum_id` | uuid NULLABLE | dipakai sebagai default saat buat period |
| `jp_duration_minutes` | smallint default 45 | SD 35, SMP 40, SMA 45 |
| `jp_per_day_max` | smallint default 10 | |
| `school_days` | text[] default `{MON,TUE,WED,THU,FRI,SAT}` | |

### 4.2 `academic_years`
`institution_id`, `name` (`2025/2026`), `start_date`, `end_date`, `is_active bool`.
- Constraint: `UNIQUE(institution_id, name)`. Partial unique aktif per institution.

### 4.3 `academic_terms`
`academic_year_id`, `name` (`Ganjil`/`Genap`/`Antara`), `sequence smallint`, `start_date`, `end_date`, `is_active bool`.
- `UNIQUE(academic_year_id, sequence)`.

### 4.4 `academic_periods`
| Kolom | Tipe | Catatan |
|---|---|---|
| `institution_id` | uuid | FK |
| `academic_year_id` | uuid | FK |
| `academic_term_id` | uuid NULL | NULL jika YEARLY |
| `curriculum_id` | uuid | FK — kurikulum aktif untuk period ini (default dari `institutions.default_curriculum_id`) |
| `code` | text | `2025/2026` atau `2025/2026-Ganjil` |
| `start_date`, `end_date` | date | |
| `is_active` | boolean | partial unique 1 active per institution |

> Inilah kunci dukungan **mid-year curriculum switch**: ganti `curriculum_id` per period (mis. Ganjil pakai K13, Genap pakai Merdeka). Atau bila benar-benar perlu mengganti di tengah period, pecah period itu jadi 2 sub-period.

### 4.5 `curriculums` (master — baru)
| Kolom | Tipe | Catatan |
|---|---|---|
| `code` | text unique | `K13`, `KURMER` (Kurikulum Merdeka), `KTSP` |
| `name` | text | `Kurikulum 2013`, `Kurikulum Merdeka` |
| `description` | text | |
| `effective_year` | smallint | tahun mulai berlaku |

> Kurikulum bersifat **global** (bukan per instansi) karena nama kurikulum adalah standar nasional. Yang per instansi adalah *adopsinya* (lihat 4.6).

### 4.6 `institution_curriculum_versions` (opsional, untuk versioning lokal)
Jika tiap instansi/yayasan membuat varian kurikulum sendiri (mis. menambah Mulok), bisa pakai tabel ini. Default: skip dan langsung gunakan `curriculums` global. (Tandai sebagai *deferred* kalau belum perlu.)

### 4.7 `grade_levels`
`institution_id`, `code` (`1`..`6`/`7`..`9`/`10`..`12`), `name`, `roman_numeral`, `sequence`.

### 4.8 `majors`
`institution_id`, `code` (`IPA`,`IPS`,`BHS`), `name`, `applies_from_grade_level_id`.

### 4.9 `subjects` (master kanonik)
| Kolom | Tipe | Catatan |
|---|---|---|
| `institution_id` | uuid | FK |
| `code` | text | `MTK`, `BIN` |
| `name` | text | `Matematika` |
| `category` | text CHECK (`WAJIB_NASIONAL`,`WAJIB_PEMINATAN`,`PILIHAN`,`MULOK`,`PENGEMBANGAN_DIRI`) | |
| `description` | text NULL | |

`UNIQUE(institution_id, code)`.

### 4.10 `subject_offerings`
| Kolom | Tipe | Catatan |
|---|---|---|
| `subject_id` | uuid | FK |
| `curriculum_id` | uuid | FK — **wajib** |
| `grade_level_id` | uuid | FK |
| `major_id` | uuid NULL | |
| `academic_period_id` | uuid NULL | NULL = template berlaku semua period; isi jika ada override |
| `weekly_jp` | smallint | |
| `is_active` | boolean default true | |

`UNIQUE(subject_id, curriculum_id, grade_level_id, major_id, academic_period_id)` (NULLS NOT DISTINCT).

> Resolusi runtime: untuk class di `period P` dengan kurikulum K, ambil offerings di mana `(curriculum=K, grade=class.grade, major=class.major, period IN (P, NULL))` — yang `period=P` menang atas yang `NULL`.

### 4.11 `time_slots`
`institution_id`, `day_of_week` (`MON`..`SUN`), `slot_number smallint`, `start_time`, `end_time`, `is_break bool`.
`UNIQUE(institution_id, day_of_week, slot_number)`.

### 4.12 `rooms`
`institution_id`, `code`, `name`, `capacity`, `type` (`KELAS`,`LAB_IPA`,`LAB_KOMPUTER`,`OLAHRAGA`,`AULA`).

### 4.13 `classes` (rombel)
| Kolom | Tipe | Catatan |
|---|---|---|
| `institution_id` | uuid | FK |
| `academic_period_id` | uuid | FK |
| `grade_level_id`, `major_id?` | uuid | |
| `name` | text | `1`, `A`, `IPA-1` |
| `room_id` | uuid NULL | ruang utama |
| `capacity` | smallint default 36 | |

`UNIQUE(academic_period_id, grade_level_id, major_id, name)`.
> Wali kelas TIDAK lagi disimpan sebagai kolom di sini — pakai pivot `homeroom_assignments` (4.14).

### 4.14 `homeroom_assignments` (wali kelas — pivot, baru)
| Kolom | Tipe | Catatan |
|---|---|---|
| `class_id` | uuid | FK |
| `teacher_id` | uuid | FK |
| `role` | text CHECK (`PRIMARY`,`CO_HOMEROOM`) default `PRIMARY` | |
| `start_date` | date | |
| `end_date` | date NULL | NULL = berjalan |
| `status` | text CHECK (`ACTIVE`,`ENDED`,`REPLACED`) default `ACTIVE` | |
| `notes` | text NULL | |

Constraint:
```sql
-- Hanya 1 PRIMARY aktif per class
CREATE UNIQUE INDEX uq_primary_homeroom
  ON homeroom_assignments(class_id)
  WHERE role = 'PRIMARY' AND status = 'ACTIVE' AND deleted_at IS NULL;
```
> Ini lebih profesional: ganti wali kelas di tengah jalan tetap menyimpan riwayat (siapa, sejak kapan, sampai kapan, catatan kenapa diganti).

### 4.15 `class_enrollments`
| Kolom | Tipe | Catatan |
|---|---|---|
| `class_id` | uuid | FK |
| `student_id` | uuid | FK |
| `academic_period_id` | uuid | FK (= class.period) |
| `status` | text CHECK (`ACTIVE`,`MOVED`,`WITHDRAWN`,`PROMOTED`,`REPEATED`) default `ACTIVE` | |
| `enrolled_at` | timestamptz | |
| `ended_at` | timestamptz NULL | diisi saat status berubah |
| `source` | text CHECK (`MANUAL`,`PROMOTION`,`IMPORT`) default `MANUAL` | jejak asal data |
| `previous_enrollment_id` | uuid NULL FK self | dipakai oleh promotion (lihat 5.7) |

Partial unique: 1 siswa **aktif** di 1 kelas per period (sudah dijelaskan v1).

### 4.16 `teaching_assignments` (1 mapel di 1 kelas)
| Kolom | Tipe | Catatan |
|---|---|---|
| `class_id` | uuid | FK |
| `subject_id` | uuid | FK |
| `academic_period_id` | uuid | FK |
| `weekly_jp_override` | smallint NULL | |

`UNIQUE(class_id, subject_id, academic_period_id)`.
> Field `teacher_id` **dihapus** dari sini — pindah ke pivot 4.17.

### 4.17 `teaching_assignment_teachers` (pivot multi-guru, baru — team teaching)
| Kolom | Tipe | Catatan |
|---|---|---|
| `teaching_assignment_id` | uuid | FK |
| `teacher_id` | uuid | FK |
| `role` | text CHECK (`LEAD`,`CO_TEACHER`,`ASSISTANT`,`SUBSTITUTE`) default `LEAD` | |
| `start_date` | date | |
| `end_date` | date NULL | NULL = berjalan |
| `status` | text CHECK (`ACTIVE`,`ENDED`) default `ACTIVE` | |
| `weekly_jp_share` | smallint NULL | jika perlu pembagian JP eksplisit |

Constraint:
```sql
-- Hanya 1 LEAD aktif per assignment (boleh banyak CO/ASSISTANT)
CREATE UNIQUE INDEX uq_lead_teacher
  ON teaching_assignment_teachers(teaching_assignment_id)
  WHERE role = 'LEAD' AND status = 'ACTIVE' AND deleted_at IS NULL;
```

> Mendukung skenario: ganti guru di tengah jalan (substitute), team teaching (lead + co), dan auditing siapa mengajar kapan.

### 4.18 `schedule_entries`
| Kolom | Tipe | Catatan |
|---|---|---|
| `academic_period_id` | uuid | FK |
| `class_id` | uuid | FK |
| `teaching_assignment_id` | uuid | FK |
| `time_slot_id` | uuid | FK |
| `room_id` | uuid NULL | FK |

Constraint anti-bentrok (gunakan EXCLUDE/UNIQUE partial):
- `(class_id, time_slot_id)` unik per period.
- `(room_id, time_slot_id)` unik per period (kalau room di-set).
- Bentrok **guru** divalidasi via trigger/check function: tidak boleh ada 2 entries di slot sama yang punya `LEAD ACTIVE teacher` yang sama (atau `CO` aktif yang sama jika perlu strict).

---

## 5. Flow End-to-End

### 5.1 Setup awal instansi (1×)
1. Buat **Curriculum** master (mis. K13, KURMER) — global, dilakukan superadmin yayasan sekali.
2. Buat **Institution** dengan: `academic_term_mode`, `terms_per_year`, `has_majors`, `default_curriculum_id`, `jp_duration_minutes`, `school_days`.
3. Generate **GradeLevels** sesuai jenjang (template otomatis SD/SMP/SMA).
4. (Opsional) Definisikan **Majors** kalau `has_majors=true`.
5. Definisikan **TimeSlots** + **Rooms**.

### 5.2 Buka tahun ajaran
6. Buat **AcademicYear** baru → set `is_active`.
7. Sistem auto-generate **AcademicTerms** (mengikuti `terms_per_year`).
8. Sistem auto-generate **AcademicPeriods**, default `curriculum_id = institution.default_curriculum_id`. Admin boleh override per period (mis. Ganjil K13, Genap KURMER → mid-year switch).
9. Set 1 period sebagai aktif.

### 5.3 Master mapel & penawaran
10. Definisikan **Subjects** master (sekali per instansi).
11. Definisikan **SubjectOfferings** untuk setiap kombinasi `(subject, curriculum, grade_level, major?)`. Boleh isi `academic_period_id=NULL` agar berlaku semua period dengan kurikulum yang sama.

### 5.4 Pembentukan kelas & wali
12. Buat **Classes** untuk period aktif.
13. Tetapkan **Wali Kelas** via `homeroom_assignments` (PRIMARY). Tambah CO_HOMEROOM bila perlu.

### 5.5 Penempatan siswa
14. Mode **Manual / Bulk Import / Promotion** (lihat 5.7).
15. Validasi `count(active enrollment) <= class.capacity`.

### 5.6 Penugasan mengajar (team teaching)
16. Sistem auto-generate baris kosong `teaching_assignments` untuk tiap kelas berdasarkan `subject_offerings` yang relevan dengan `(class.curriculum=period.curriculum, class.grade, class.major)`.
17. Admin assign **LEAD teacher** lewat `teaching_assignment_teachers`. Boleh tambah CO/ASSISTANT/SUBSTITUTE.
18. Validasi total `weekly_jp` per kelas vs kuota.

### 5.7 **Promosi kelas (kenaikan)** — opsional, dengan review
> Skenario: di akhir tahun ajaran, banyak siswa harus pindah dari kelas lama ke kelas baru di tahun ajaran berikutnya.

Workflow:
1. Admin pilih `source_period` (lama) dan `target_period` (baru) yang sudah punya `Classes` dibuat.
2. Sistem **dry-run** generate proposal pemetaan: untuk setiap `class_enrollment` aktif di source_period, cocokkan ke kelas di target_period dengan `grade_level.sequence = source.grade.sequence + 1` (dan major jika ada). Pemilihan kelas tujuan default: round-robin / kapasitas terkecil.
3. Tampilkan **review screen** (UI di Bab 11.7): siswa, kelas asal, kelas tujuan (editable per baris), keputusan (`PROMOTE`/`REPEAT`/`GRADUATE`/`SKIP`).
4. Admin commit. Sistem:
   - Update enrollment lama → `status='PROMOTED'`, `ended_at=now()`.
   - Insert enrollment baru (`source='PROMOTION'`, `previous_enrollment_id=...`).
5. Audit trail tersimpan via `previous_enrollment_id` chain.

> Untuk siswa yang `REPEAT` (tinggal kelas), enrollment baru dibuat di kelas tingkat yang sama di target_period.

### 5.8 Penjadwalan & konsumsi siswa
19. Buat **ScheduleEntries** memasangkan `teaching_assignment` ke `time_slot` (+ room).
20. Validasi konflik (kelas/guru/ruang).
21. Siswa: `enrollment_aktif → class → schedule_entries` urut hari + slot.
22. Guru: `teaching_assignment_teachers (LEAD/CO active) → assignment → schedule_entries`.

---

## 6. Diagram Relasi (v2)

```
Curriculum 1 ── n AcademicPeriod
Institution 1 ── n AcademicYear ── n AcademicTerm
Institution 1 ── n AcademicPeriod (year+term+curriculum)
Institution 1 ── n GradeLevel / Major / Subject / TimeSlot / Room

Subject 1 ── n SubjectOffering ── 1 Curriculum
SubjectOffering ── 1 GradeLevel, 0..1 Major, 0..1 AcademicPeriod

AcademicPeriod 1 ── n Class
Class 1 ── n HomeroomAssignment ── 1 Teacher (PRIMARY/CO_HOMEROOM)
Class 1 ── n ClassEnrollment ── 1 Student
Class 1 ── n TeachingAssignment ── 1 Subject
TeachingAssignment 1 ── n TeachingAssignmentTeacher ── 1 Teacher (LEAD/CO/SUB)
TeachingAssignment 1 ── n ScheduleEntry ── 1 TimeSlot, 0..1 Room
```

---

## 7. Acceptance Criteria

1. **Konfigurasi**:
   - `academic_periods.curriculum_id` boleh berbeda antar period dalam 1 `academic_year` (mid-year switch terdukung).
   - Subject offering tanpa `curriculum_id` ditolak (NOT NULL).
2. **Wali kelas**:
   - Tidak boleh ada 2 row PRIMARY ACTIVE pada `class` yang sama (partial unique).
   - Saat ganti wali, sistem mengakhiri row lama (`status='REPLACED'`, `end_date=hari_ini`) lalu insert row baru.
3. **Team teaching**:
   - Per `teaching_assignment`, hanya boleh 1 LEAD ACTIVE.
   - Substitusi: row LEAD lama menjadi `status='ENDED'` `end_date=...`; row LEAD baru ACTIVE.
   - Validasi guru lintas instansi tetap berlaku.
4. **Schedule**:
   - Tidak ada 2 entries di `(class, slot)` sama, atau `(room, slot)` sama, atau `(LEAD teacher, slot)` sama.
   - Jumlah entries per `teaching_assignment` per minggu = `coalesce(weekly_jp_override, subject_offering.weekly_jp)`.
5. **Promosi**:
   - Endpoint `POST /class-promotions/preview` mengembalikan proposal tanpa side effect.
   - `POST /class-promotions/commit` idempotent terhadap `(source_period_id, target_period_id)` (rerun tidak duplikat).
6. **Resolusi offering** untuk class C di period P:
   ```
   pilih offerings
   where curriculum = P.curriculum
     and grade_level = C.grade_level
     and (major = C.major OR major IS NULL untuk mapel non-peminatan)
     and (period_id = P.id OR period_id IS NULL)
   prioritaskan period_id = P.id
   ```
7. **API kontrak minimal**:
   - `GET /students/{id}/schedule?period_id=...`
   - `GET /teachers/{id}/schedule?period_id=...`
   - `GET /classes/{id}/schedule?period_id=...`
   - `POST /academic-years` cascade buat terms+periods.
   - `POST /classes/{id}/homerooms` (assign), `PATCH ...` (replace).
   - `POST /teaching-assignments/{id}/teachers` (assign LEAD/CO/SUB).
   - `POST /class-promotions/preview` & `.../commit`.

---

## 8. Migrasi dari Skema Saat Ini

1. Tambah ekstensi/fungsi `uuidv7()` jika belum ada.
2. Buat tabel: `curriculums`, `academic_periods`, `time_slots`, `rooms`, `grade_levels`, `majors`, `subject_offerings`, `classes`, `class_enrollments`, `teaching_assignments`, `teaching_assignment_teachers`, `homeroom_assignments`, `schedule_entries`.
3. Tambah kolom `institutions`: `academic_term_mode`, `terms_per_year`, `has_majors`, `default_curriculum_id`, `jp_duration_minutes`, `jp_per_day_max`, `school_days`.
4. Backfill `grade_levels`/`majors` dari nilai distinct kolom lama `subjects.tingkatan`/`subjects.jurusan`.
5. Pecah `subjects` lama:
   - Insert ke `subjects` baru (master).
   - Insert ke `subject_offerings` dengan `curriculum_id = institution.default_curriculum_id`, `weekly_jp = jumlah_jp`, `period=NULL`.
6. Drop kolom `tingkatan`, `jurusan`, `jumlah_jp` di `subjects` setelah verifikasi.
7. Untuk `academic_years` existing, generate `academic_periods` (curriculum default).

---

## 9. Pertanyaan Terbuka (yang masih)

1. ~~Kurikulum~~ ✅ → masuk
2. ~~Team teaching~~ ✅ → masuk
3. Mapel gabungan lintas rombel → defer
4. Pilihan mapel per siswa → defer
5. ~~Wali kelas profesional~~ ✅ → pivot homeroom_assignments
6. ~~Auto-promote opsional~~ ✅ → workflow promotion
7. **(Baru)** Apakah `institution_curriculum_versions` perlu sekarang? Default: skip, langsung pakai `curriculums` global.
8. **(Baru)** Penanganan pelajaran tanpa kurikulum (mis. Ekstrakurikuler, Bimbingan Konseling) — masuk `subjects.category='PENGEMBANGAN_DIRI'` tapi mungkin tidak butuh `curriculum_id`. Saran: tetap wajib `curriculum_id` agar uniform; gunakan `category` untuk pembedaan.

---

## 10. Ringkasan Eksekusi (TL;DR untuk AI agent)

> Implementasikan dalam urutan PR berikut:
>
> 1. **Curriculum & Period foundation**: tambah kolom `institutions`, buat `curriculums`, `academic_years`, `academic_terms`, `academic_periods` + trigger generator.
> 2. **Master akademik**: `grade_levels`, `majors`, `time_slots`, `rooms`.
> 3. **Subject refactor**: drop kolom lama, buat `subject_offerings` + script backfill (semua mapel lama → offering kurikulum default).
> 4. **Classes & Homeroom**: tabel `classes` + `homeroom_assignments` + UI assign/replace wali.
> 5. **Enrollments**: tabel `class_enrollments` + partial unique active.
> 6. **Teaching assignments + team teaching**: tabel `teaching_assignments` & `teaching_assignment_teachers`.
> 7. **Schedules**: tabel `schedule_entries` + 3 constraint anti-bentrok.
> 8. **Class promotion**: endpoint preview & commit, view review.
> 9. **API & UI** sesuai Bab 11.

---

## 11. UI / UX (deskriptif per layar)

> Tujuan bab ini: memberi AI agent gambaran tampilan tiap layar tanpa ambigu. Komponen mengacu istilah umum (table, form, drawer, modal, stepper, kanban) — silakan dipetakan ke design system project (mis. shadcn/ui, MUI, Ant). Layout default: **2-pane** (sidebar kiri + main content) dengan **breadcrumb** di atas, **page header** (judul + action buttons), lalu konten.

### 11.0 Standar Komponen
- **Page header** = judul + subjudul + tombol action utama (kanan atas).
- **Filter bar** = baris di atas tabel: select periode aktif, search, filter relevan.
- **Empty state** = ilustrasi + 1 paragraf + CTA membuat data pertama.
- **Form** pakai 2-kolom desktop, 1-kolom mobile. Field wajib bertanda `*`.
- **Konfirmasi destruktif** pakai modal dengan `confirm to type "HAPUS"` untuk operasi non-undoable.
- **Banner Periode Aktif** muncul di seluruh halaman akademik agar user tahu data yang ditampilkan terikat period mana. Ada switcher cepat di pojok kanan atas header.

### 11.1 Pengaturan Instansi (`/admin/institutions/:id/settings`)
- **Tabs**: Umum • Akademik • Periode • Kurikulum • Jadwal & Ruang.
- **Tab Akademik**: form berisi `Mode Periode` (radio: *Tahunan* / *Per Semester*), `Jumlah Term` (jika Semester), `Punya Jurusan` (toggle), `Durasi 1 JP (menit)`, `JP per Hari Maks`, `Hari Sekolah` (multi-select chip MON–SUN).
- **Tab Kurikulum**: list kurikulum yang tersedia, tombol *Tetapkan Kurikulum Default*. Disclaimer: "Kurikulum default ini akan dipakai sebagai nilai awal saat membuat periode akademik baru, dan masih bisa di-override per periode."

### 11.2 Tahun Ajaran & Periode (`/akademik/tahun-ajaran`)
- **List view**: tabel kolom *Nama* (`2025/2026`), *Tanggal Mulai*, *Tanggal Selesai*, *Status* (badge aktif/non-aktif), *Jumlah Term*, *Aksi*.
- **Detail view** (drawer/sheet): timeline term-term + period yang ter-generate. Tiap kartu period menampilkan: kode period, kurikulum aktif (badge), tombol *Ganti Kurikulum*, status aktif.
- **Action "Buat Tahun Ajaran"**: modal stepper 3 langkah:
  1. Tanggal & nama tahun ajaran.
  2. Konfirmasi term yang akan dibuat (preview, mengikuti `terms_per_year`).
  3. Pilih kurikulum default tiap period (pre-filled dari setting instansi).
- Setelah commit, sistem menampilkan banner sukses + opsi *Aktifkan Sekarang*.

### 11.3 Master Mata Pelajaran (`/akademik/mapel`)
- **Two-tab page**:
  - **Mata Pelajaran (master)**: tabel `Kode • Nama • Kategori • Deskripsi`. Form sederhana.
  - **Penawaran (offerings)**: tabel filterable berdasar Kurikulum, Tingkat, Jurusan, Periode. Kolom: `Mapel • Kurikulum • Tingkat • Jurusan • JP/minggu • Periode (atau "Semua")`.
- **Form Offering** (modal): cascading select Subject → Curriculum → Grade → Major → Period (opsional, default "Semua"), input JP.
- **Bulk action**: tombol *Salin dari Kurikulum X ke Y* untuk migrasi cepat saat ganti kurikulum.

### 11.4 Kelas / Rombel (`/akademik/kelas`)
- **Filter bar**: Period (default aktif), Tingkat, Jurusan, search nama.
- **Tabel utama** kolom: `Nama (X IPA 1) • Tingkat • Jurusan • Wali Kelas (badge nama, ikon edit) • Jumlah Siswa / Kapasitas (progress bar) • Ruang • Aksi`.
- **Detail kelas** (`/kelas/:id`) — **3-tab page**:
  - **Tab Siswa**: tabel siswa + tombol *Tambah Siswa* (drawer search + multi-select), bulk move ke kelas lain.
  - **Tab Pengampu**: tabel mapel di kelas ini → tiap baris menampilkan LEAD teacher (avatar+nama), CO teachers (avatar group), tombol *Atur Guru* membuka drawer dengan list pivot `teaching_assignment_teachers` lengkap (history start/end date).
  - **Tab Jadwal**: grid mingguan (7 hari × N slot). Drag-and-drop teaching_assignment ke slot. Bentrok ditampilkan merah.
- **Side card** di kanan: kartu Wali Kelas dengan tombol *Ganti Wali* (modal: pilih guru baru, tanggal efektif, alasan → membuat row pivot baru, mengakhiri yang lama).

### 11.5 Penugasan Guru (`/akademik/penugasan`)
- **List**: tabel global `Kelas • Mapel • LEAD • CO • Status • Periode`.
- **Drawer Edit**: Tabbed timeline untuk pivot teacher per assignment. User dapat:
  - Tambah guru (pilih role LEAD/CO/SUB, tanggal mulai).
  - Akhiri penugasan (set end_date, status ENDED).
  - Sistem menolak set role LEAD jika sudah ada LEAD ACTIVE → tampilkan toast error.

### 11.6 Penjadwalan (`/akademik/jadwal`)
- **Grid timetable** per kelas (default), bisa switch ke per-guru atau per-ruang.
- Sumbu Y = slot (jam ke-1 dst), X = hari. Sel berisi kartu kecil `Mapel\nGuru\nRuang`.
- **Validasi visual**: bentrok guru → border merah + tooltip "Pak X juga mengajar XII IPA 2 jam ke-3".
- Tombol *Ekspor PDF* + *Cetak* per kelas.

### 11.7 Promosi Kelas (`/akademik/promosi-kelas`) — **fitur opsional**
- **Stepper 4 langkah**:
  1. **Pilih periode**: select source_period (lama, harus ada enrollment) + target_period (baru, harus sudah ada classes).
  2. **Aturan default**: opsi: *Otomatis ke tingkat berikutnya* (default) / *Pertahankan komposisi kelas* (siswa kelas X-1 → XI-1) / *Acak rata*. Threshold tinggal-kelas (mis. status manual).
  3. **Review**: tabel siswa dengan kolom *Asal • Tujuan (editable dropdown) • Keputusan* (`PROMOTE`/`REPEAT`/`GRADUATE`/`SKIP`). Filter siswa, bulk edit. Banner ringkasan (mis. "350 siswa naik, 5 tinggal kelas, 0 lulus").
  4. **Commit**: tombol *Jalankan Promosi*. Setelah commit, tampil halaman hasil dengan tombol *Lihat Riwayat* per siswa.
- **Idempotency**: jika user re-run dengan source/target sama, sistem mendeteksi dan menampilkan modal "Promosi sudah pernah dijalankan untuk periode ini, lanjutkan akan menambah enrollment baru. Disarankan rollback dulu."

### 11.8 Tampilan Siswa (`/portal/siswa/jadwal`)
- **Banner**: nama siswa + kelas aktif + period.
- **Toggle**: *Tampilan Mingguan* (grid) / *Tampilan Hari Ini* (list).
- Kartu pelajaran berisi: jam, mapel, guru, ruang. Klik → detail mapel.

### 11.9 Tampilan Guru (`/portal/guru/jadwal`)
- Mirip 11.8, dengan filter *Hanya yang LEAD* / *Termasuk CO* / *Termasuk substitute*.
- Tombol *Tukar Jadwal* (defer, future scope).

### 11.10 State, Notifikasi, & Edge Case UI
- **Banner curriculum mismatch**: kalau period aktif punya kurikulum berbeda dari period sebelumnya, tampilkan banner di list mapel: "Period ini menggunakan Kurikulum Merdeka. Penawaran dari K13 tidak ditampilkan."
- **Banner empty offering**: jika kelas dibuat tapi belum ada offering yang resolve, tampilkan callout di tab Pengampu: "Belum ada mata pelajaran untuk Tingkat X / Kurikulum Y — tambahkan offering dulu di /akademik/mapel."
- **Konfirmasi ganti wali / ganti LEAD**: modal yang menampilkan timeline ringkas (siapa lama, kapan berakhir, siapa baru, sejak kapan) sebelum commit.
- **Audit drawer**: setiap entitas dengan jejak (homeroom, teaching teacher, enrollment) punya tab/drawer "Riwayat" yang menampilkan log start/end + alasan.

---

## 12. Catatan untuk AI Agent
- Saat membuat migration, **selalu** sertakan rollback (`down`).
- Validasi cross-institution (guru/siswa/ruang berbeda instansi dengan kelas) **wajib** ada di service layer + DB constraint (denormalisasi `institution_id` boleh).
- Saat melakukan operasi pivot (homeroom/teacher), **jangan UPDATE row lama secara destruktif** — selalu append-only: end the old, insert the new.
- Pakai transaksi DB untuk operasi multi-tabel (promotion commit, ganti wali, ganti LEAD).
