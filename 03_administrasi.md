# 03 — Modul Administrasi

> **Fungsi:** Operasional non-akademik sekolah
> **Status:** Draft — beberapa integrasi belum dikonfirmasi
> **Last Updated:** 2025

---

## 📋 Daftar Sub-Modul

1. [Pengumuman](#1-pengumuman)
2. [Inventaris](#2-inventaris)
3. [Buku Tamu](#3-buku-tamu)
4. [WhatsApp Integration](#4-whatsapp-integration)
5. [Donasi](#5-donasi)

---

## 1. Pengumuman

### 📌 Deskripsi
Sistem penyebaran informasi/pengumuman ke seluruh atau sebagian komunitas sekolah.

### 🔄 Flow

```
Admin / Guru buat pengumuman
    ↓
Tentukan target penerima:
    ├── Semua user
    ├── Per role (siswa / orang tua / guru)
    ├── Per kelas
    └── Per individu
    ↓
Set tanggal publish & expired (opsional)
    ↓
Publish → notifikasi dikirim ke target
    ↓
User bisa lihat pengumuman di dashboard / mobile
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `title` | string | |
| `content` | text | Rich text atau plain? TBD |
| `type` | enum | `general` / `academic` / `financial` / `event` |
| `target_type` | enum | `all` / `role` / `class` / `individual` |
| `target_ids` | json | Array of role/class/user IDs |
| `attachment` | string | File lampiran (nullable) |
| `published_at` | timestamp | |
| `expired_at` | timestamp | Nullable |
| `is_pinned` | boolean | Pengumuman penting |
| `created_by` | UUID | |

### ⚙️ Business Rules

- Pengumuman yang expired tidak tampil di feed tapi masih tersimpan
- Pengumuman yang di-pin tampil di bagian atas
- Notifikasi push (mobile) + in-app untuk setiap pengumuman baru

### ❗ GAP / TBD

- [ ] Apakah pengumuman juga dikirim via WhatsApp?
- [ ] Apakah pengumuman bisa dalam format rich text (bold, gambar, dll)?
- [ ] Apakah siswa/guru bisa balas pengumuman (komentar)?
- [ ] Siapa saja yang bisa buat pengumuman? (role)

---

## 2. Inventaris

### 📌 Deskripsi
Manajemen aset dan barang milik sekolah.

### 🔄 Flow

```
Admin input data barang/aset
    ↓
Tentukan kategori, kondisi, lokasi
    ↓
Barang tersimpan dalam inventaris
    ↓
Perubahan kondisi / lokasi diupdate
    ↓
    ├── Peminjaman barang → catat peminjam + waktu
    │       ↓
    │   Barang dikembalikan → update status
    │
    └── Barang rusak / hilang → update kondisi + laporan
```

### 📝 Field — Aset/Barang

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Nama barang |
| `code` | string | Kode inventaris |
| `category` | enum | `electronics` / `furniture` / `sports` / `books` / `other` |
| `quantity` | integer | Jumlah |
| `unit` | string | Pcs, set, dll |
| `condition` | enum | `good` / `damaged` / `lost` |
| `location` | string | Ruang/lokasi penyimpanan |
| `purchase_date` | date | |
| `purchase_price` | decimal | |
| `source` | enum | `purchase` / `donation` / `grant` ⚠️ TBD |
| `notes` | text | |
| `photo` | string | ⚠️ TBD |

### 📝 Field — Peminjaman

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `item_id` | UUID | |
| `borrower_id` | UUID | User yang meminjam |
| `borrowed_at` | timestamp | |
| `due_date` | date | |
| `returned_at` | timestamp | Nullable |
| `condition_before` | string | |
| `condition_after` | string | Nullable |
| `notes` | text | |

### ❗ GAP / TBD

- [ ] Apakah ada fitur barcode/QR untuk scan inventaris?
- [ ] Apakah siswa bisa meminjam barang atau hanya guru/staf?
- [ ] Apakah ada laporan inventaris (tahunan)?
- [ ] Integrasi dengan keuangan (nilai aset)?

---

## 3. Buku Tamu

### 📌 Deskripsi
Pencatatan kunjungan tamu ke sekolah.

### 🔄 Flow

```
Tamu datang ke sekolah
    ↓
Staf / Satpam input data tamu
    ↓
Tamu tanda tangan / foto (TBD)
    ↓
Tamu mendapat badge/kartu tamu (TBD)
    ↓
Tamu selesai kunjungan → catat waktu keluar
```

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `full_name` | string | |
| `id_number` | string | No KTP/identitas |
| `organization` | string | Instansi/asal |
| `purpose` | text | Tujuan kunjungan |
| `person_visited` | string | Nama yang dituju |
| `check_in` | timestamp | |
| `check_out` | timestamp | Nullable |
| `photo` | string | Foto tamu ⚠️ TBD |
| `recorded_by` | UUID | |

### ❗ GAP / TBD

- [ ] Apakah ada foto tamu (webcam)?
- [ ] Apakah ada cetak kartu tamu?
- [ ] Apakah ada laporan rekapitulasi tamu?

---

## 4. WhatsApp Integration

### 📌 Deskripsi
Pengiriman notifikasi dan pesan ke orang tua / siswa / guru via WhatsApp.

### ⚠️ Status: Belum dikonfirmasi API-nya

### 🔄 Flow (Asumsi)

```
Event terjadi di sistem (tagihan, pelanggaran, pengumuman, dll)
    ↓
Sistem trigger kirim WA
    ↓
Pesan dikirim via WhatsApp API ke nomor tujuan
    ↓
Log pengiriman tersimpan (success/failed)
```

### Use Cases WA Notification

| Event | Penerima | Template |
|-------|----------|----------|
| Pendaftar PPDB baru | Admin | "Ada pendaftar baru: {nama}" |
| Status PPDB diterima/ditolak | Pendaftar | "Selamat, ananda diterima..." |
| Tagihan baru | Orang tua | "Tagihan {nama} sebesar {nominal}..." |
| Tagihan overdue | Orang tua | "Tagihan {nama} sudah jatuh tempo..." |
| Pelanggaran | Orang tua | "Ananda melakukan pelanggaran..." |
| Siswa tidak hadir | Orang tua | "Ananda tidak hadir hari ini..." |
| Pengumuman penting | Semua | Isi pengumuman |

### 📝 Field — Log WA

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `phone` | string | Nomor tujuan |
| `message` | text | Isi pesan |
| `template_id` | string | Nama template |
| `status` | enum | `pending` / `sent` / `failed` |
| `sent_at` | timestamp | |
| `error_message` | text | Nullable |
| `reference_type` | string | Event yang memicu |
| `reference_id` | UUID | |

### ❗ GAP / TBD

- [ ] **API WA mana yang dipakai?** (Fonnte? WablaS? Twilio? Official WhatsApp Business API?)
- [ ] Apakah perlu template approval (jika pakai Official WA API)?
- [ ] Apakah ada batasan kuota pesan per bulan?
- [ ] Apakah WA bisa 2 arah (orang tua balas → masuk ke sistem)?
- [ ] Nomor WA sekolah menggunakan nomor apa?

---

## 5. Donasi

### 📌 Deskripsi
Manajemen donasi dari orang tua/alumni/donatur.

### 🔄 Flow

```
Admin buat campaign donasi (opsional)
    ↓
Donatur melakukan donasi:
    ├── Langsung (tunai) → Admin input manual
    └── Transfer → konfirmasi manual atau otomatis (TBD)
    ↓
Donasi tercatat + laporan donasi
    ↓
Laporan penggunaan donasi (TBD)
```

### 📝 Field — Donasi

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `donor_name` | string | |
| `donor_phone` | string | |
| `donor_type` | enum | `parent` / `alumni` / `public` / `organization` |
| `campaign_id` | UUID | FK ke campaign (nullable) |
| `amount` | decimal | |
| `payment_method` | enum | `cash` / `transfer` |
| `is_anonymous` | boolean | |
| `notes` | text | |
| `date` | date | |
| `recorded_by` | UUID | |

### ❗ GAP / TBD

- [ ] Apakah ada campaign donasi dengan target tertentu?
- [ ] Apakah ada laporan penggunaan dana donasi?
- [ ] Apakah donasi masuk ke cashbox keuangan?
- [ ] Apakah ada fitur donasi online (payment gateway)?

---

## 🏗️ Struktur Tabel (Summary)

```
announcements
  └── announcement_targets (pivot)

inventory_items
  └── inventory_loans

guest_book

whatsapp_logs
whatsapp_templates

donations
  └── donation_campaigns
```

---

## ❗ GAP SUMMARY — Modul Administrasi

| Item | Status | Prioritas |
|------|--------|-----------|
| WA API provider yang dipakai | ❌ TBD | Critical |
| WA 2 arah (reply dari orang tua) | ❌ TBD | Medium |
| Pengumuman via WA | ❌ TBD | Medium |
| Donasi online (payment gateway) | ❌ TBD | Medium |
| Barcode/QR inventaris | ❌ TBD | Low |
| Rich text pengumuman | ❌ TBD | Low |