# 01 — Modul Dashboard

> **Fungsi:** Ringkasan dan monitoring sistem secara keseluruhan
> **Status:** Draft — sumber data bergantung pada modul lain
> **Last Updated:** 2025

---

## 📌 Deskripsi

Dashboard adalah **aggregasi data** dari semua modul. Tidak punya logic bisnis sendiri, tapi sangat bergantung pada modul lain yang sudah selesai.

> ⚠️ **Penting:** Dashboard diimplementasikan **terakhir** setelah modul core selesai.

---

## 👥 Dashboard per Role

Setiap role punya tampilan dashboard yang berbeda.

### 🔵 Dashboard Admin / Staff

```
┌─────────────────────────────────────────┐
│  Statistik Cepat                        │
│  [Jumlah Siswa] [Guru] [Staf] [Kelas]  │
├─────────────────────────────────────────┤
│  Grafik Absensi Harian (minggu ini)     │
├───────────────┬─────────────────────────┤
│  Tagihan      │  Notifikasi Terbaru     │
│  Belum Lunas  │                         │
├───────────────┴─────────────────────────┤
│  PPDB Terbaru (pending)                 │
└─────────────────────────────────────────┘
```

**Widget yang tersedia:**

| Widget | Data Source | Keterangan |
|--------|-------------|------------|
| Total siswa aktif | `students.status = active` | |
| Total guru aktif | `teachers.status = active` | |
| Total staf | `staff.status = active` | |
| Total kelas | `classes` (tahun ajaran aktif) | |
| Absensi hari ini | `daily_attendances.date = today` | % hadir/sakit/alpha |
| Grafik absensi mingguan | `daily_attendances` (7 hari terakhir) | Line chart |
| Tagihan belum lunas | `student_billings.status = unpaid` | Total nominal |
| Tagihan overdue | `student_billings.status = overdue` | |
| Pemasukan bulan ini | `transactions.type = income` | |
| Pengeluaran bulan ini | `transactions.type = expense` | |
| PPDB pending | `ppdb_registrations.status = pending` | |
| Pelanggaran terbaru | `student_violations` (recent) | |
| Pengumuman aktif | `announcements.published_at <= now` | |

---

### 🟢 Dashboard Guru

```
┌─────────────────────────────────────────┐
│  Jadwal Mengajar Hari Ini               │
├─────────────────────────────────────────┤
│  Kelas Saya (jika wali kelas)           │
│  [Hadir: X] [Sakit: X] [Alpha: X]      │
├─────────────────────────────────────────┤
│  Tugas yang Belum Dinilai               │
├─────────────────────────────────────────┤
│  Pengumuman Terbaru                     │
└─────────────────────────────────────────┘
```

| Widget | Data Source |
|--------|-------------|
| Jadwal hari ini | `schedules` (filtered by teacher + today) |
| Presensi kelas saya | `daily_attendances` (kelas wali) |
| Tugas belum dinilai | `assignment_submissions.status = submitted` |
| Pengumuman | `announcements` (target: role guru / all) |

---

### 🟡 Dashboard Siswa (Mobile)

```
┌─────────────────────────────────────────┐
│  Halo, {nama siswa}!                    │
│  Kelas {kelas} | {tanggal}              │
├─────────────────────────────────────────┤
│  Jadwal Hari Ini                        │
├─────────────────────────────────────────┤
│  Saldo Kartu                            │
├─────────────────────────────────────────┤
│  Tugas Mendatang                        │
├─────────────────────────────────────────┤
│  Pengumuman                             │
└─────────────────────────────────────────┘
```

| Widget | Data Source |
|--------|-------------|
| Jadwal hari ini | `schedules` (kelas siswa + hari ini) |
| Saldo kartu | `cards.balance` |
| Tugas deadline dekat | `assignments.deadline` (7 hari ke depan) |
| Status kehadiran hari ini | `daily_attendances` |
| Notifikasi | `notifications` |

---

### 🟠 Dashboard Orang Tua (Mobile)

```
┌─────────────────────────────────────────┐
│  Pantau {nama anak}                     │
├─────────────────────────────────────────┤
│  Kehadiran Bulan Ini                    │
│  [Hadir: X] [Sakit: X] [Izin: X]      │
├─────────────────────────────────────────┤
│  Tagihan                                │
│  [Lunas: X] [Belum Lunas: X]           │
├─────────────────────────────────────────┤
│  Saldo Kartu Anak                       │
├─────────────────────────────────────────┤
│  Notifikasi Terbaru                     │
└─────────────────────────────────────────┘
```

---

## 📊 Grafik & Visualisasi

| Grafik | Tipe | Data |
|--------|------|------|
| Absensi mingguan | Line chart | Hadir / Sakit / Alpha per hari |
| Keuangan bulanan | Bar chart | Income vs Expense |
| PPDB progress | Donut chart | Pending / Accepted / Rejected |
| Distribusi pelanggaran | Bar chart | Per kategori |
| Progres tagihan | Progress bar | Lunas vs Belum |

---

## 🔔 Sistem Notifikasi

### Jenis Notifikasi

| Event | Target | Channel |
|-------|--------|---------|
| Tagihan baru | Orang tua | In-app + WA |
| Tagihan overdue | Orang tua | In-app + WA |
| Siswa tidak hadir | Orang tua | In-app + WA |
| Pelanggaran baru | Orang tua | In-app + WA |
| Pengumuman baru | Sesuai target | In-app + WA (opsional) |
| Tugas baru | Siswa | In-app |
| PPDB status berubah | Pendaftar | Email + WA |
| Top-up berhasil | Siswa + Orang tua | In-app |

### 📝 Field — Notifikasi

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `user_id` | UUID | Penerima notifikasi |
| `title` | string | |
| `body` | text | |
| `type` | string | Kategori notifikasi |
| `reference_type` | string | Polymorphic |
| `reference_id` | UUID | |
| `is_read` | boolean | Default: false |
| `read_at` | timestamp | |
| `created_at` | timestamp | |

---

## ⚙️ Business Rules

- Dashboard data di-cache (TTL: 5 menit) agar tidak membebani DB
- Widget yang berat (grafik keuangan) menggunakan query pre-aggregated
- Notifikasi ditandai "read" saat user klik/buka
- Notifikasi lama (> 30 hari) bisa di-archive otomatis (TBD)

---

## ❗ GAP / TBD

- [ ] Apakah dashboard bisa dikustomisasi per user (drag-drop widget)?
- [ ] Cache strategy: Redis? DB-level? File-based?
- [ ] Apakah ada fitur export laporan dari dashboard?
- [ ] Real-time update (WebSocket/Pusher) atau refresh manual?
- [ ] Apakah ada dashboard kepala sekolah yang berbeda dari admin?

---

## ❗ GAP SUMMARY — Modul Dashboard

| Item | Status | Prioritas |
|------|--------|-----------|
| Cache strategy | ❌ TBD | High |
| Real-time vs polling | ❌ TBD | Medium |
| Dashboard kepsek vs admin | ❌ TBD | Medium |
| Customizable widget | ❌ TBD | Low |
| Export dari dashboard | ❌ TBD | Low |