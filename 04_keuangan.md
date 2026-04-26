# 04 — Modul Keuangan

> **Fungsi:** Manajemen finansial sekolah
> **Status:** Partial foundation — akun, jurnal, kas, koneksi pembayaran tagihan, dan pembayaran PPDB aktif
> **Last Updated:** 2026-04-26

---

## 📋 Daftar Sub-Modul

1. [Tagihan (Billing)](#1-tagihan-billing)
2. [Transaksi](#2-transaksi)
3. [Cashbox (Kas)](#3-cashbox-kas)
4. [Pembukuan](#4-pembukuan)
5. [Tabungan Siswa](#5-tabungan-siswa)

---

## Baseline Aktif 2026-04-26

Fondasi Keuangan Cendekia yang sudah aktif:

- route `finance.index` untuk ringkasan saldo kas, jurnal, tagihan, pembayaran, donasi, dan rekap per instansi
- route `finance.transactions.index` untuk jurnal dan buku kas awal
- permission:
  - `finance.view`
  - `finance.manage`
- tabel:
  - `finance_accounts`
  - `finance_journal_entries`
  - `finance_journal_lines`
- akun default per instansi aktif:
  - `KAS-{INSTANSI}` sebagai akun kas operasional
  - `PEND-ADM-{INSTANSI}` sebagai akun pendapatan administrasi
  - `PEND-PPDB-{INSTANSI}` sebagai akun pendapatan PPDB
  - `BEBAN-OPS-{INSTANSI}` sebagai akun beban operasional
- transaksi manual yang aktif:
  - pemasukan kas: debit kas, kredit pendapatan
  - pengeluaran kas: debit beban, kredit kas
- koneksi otomatis dari Administrasi:
  - pembayaran tagihan membuat jurnal pemasukan
  - void pembayaran membuat jurnal koreksi pembalik
- koneksi otomatis dari PPDB:
  - pembayaran pendaftaran membuat jurnal pemasukan
  - void pembayaran pendaftaran membuat jurnal koreksi pembalik

Yang belum final:

- approval transaksi
- rekonsiliasi bank
- closing period
- export laporan finance-grade
- tabungan siswa
- transfer antar kas/rekening

---

## 1. Tagihan (Billing)

### 📌 Deskripsi
Sistem penagihan pembayaran kepada siswa (SPP, uang gedung, seragam, dll).

### 🔄 Flow

```
Admin buat template tagihan (jenis + nominal)
    ↓
Admin generate tagihan untuk:
    ├── Semua siswa
    ├── Per kelas
    └── Per siswa (manual)
    ↓
Sistem buat record tagihan per siswa + due date
    ↓
Siswa / Orang tua terima notifikasi tagihan
    ↓
Siswa / Orang tua bayar:
    ├── Tunai → Staf/Admin input manual
    ├── Transfer → konfirmasi manual atau otomatis (TBD)
    └── Via kartu siswa → otomatis potong saldo (TBD)
    ↓
Status tagihan: PAID
    ↓
Otomatis masuk ke transaksi & pembukuan
```

### 📝 Field — Jenis Tagihan (Template)

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Contoh: SPP Januari, Uang Gedung |
| `category` | enum | `spp` / `building` / `uniform` / `exam` / `activity` / `other` |
| `amount` | decimal | Nominal default |
| `is_recurring` | boolean | Bulanan/berkala? |
| `recurrence` | enum | `monthly` / `yearly` / `once` ⚠️ TBD |
| `due_day` | integer | Tanggal jatuh tempo (untuk bulanan) |
| `academic_year_id` | UUID | |

### 📝 Field — Tagihan Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `billing_template_id` | UUID | |
| `student_id` | UUID | |
| `amount` | decimal | Bisa berbeda dari template (diskon, dll) |
| `discount` | decimal | ⚠️ TBD |
| `discount_reason` | string | ⚠️ TBD |
| `due_date` | date | |
| `paid_at` | timestamp | |
| `paid_amount` | decimal | |
| `status` | enum | `unpaid` / `partial` / `paid` / `overdue` / `waived` |
| `payment_method` | enum | `cash` / `transfer` / `card` |
| `notes` | text | |
| `created_by` | UUID | |

### ⚙️ Business Rules

- Tagihan `overdue` otomatis jika melewati `due_date` dan belum paid
- Siswa dengan tagihan overdue > N bulan bisa di-restrict akses (TBD)
- Diskon bisa berbeda tiap siswa (misal: siswa yatim, beasiswa)
- Partial payment sudah aktif untuk tagihan administrasi dan pembayaran PPDB; aturan cicilan/denda lanjutan masih TBD

### ❗ GAP / TBD

- [ ] Apakah ada denda keterlambatan bayar?
- [ ] Apakah ada fitur diskon/beasiswa? Siapa yang approve?
- [x] Partial payment dasar untuk tagihan administrasi dan PPDB
- [ ] Integrasi payment gateway (Midtrans, dll)?
- [ ] Apakah tagihan bisa cicilan?

---

## 2. Transaksi

### 📌 Deskripsi
Record semua pergerakan uang masuk dan keluar.

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `type` | enum | `income` / `expense` |
| `category` | string | Kategori transaksi |
| `amount` | decimal | |
| `reference_id` | UUID | FK ke tagihan / pengeluaran |
| `reference_type` | string | Polymorphic (billing / expense / etc) |
| `payment_method` | enum | `cash` / `transfer` / `card` |
| `description` | text | |
| `date` | date | |
| `cashbox_id` | UUID | FK ke kas yang digunakan |
| `recorded_by` | UUID | |
| `approved_by` | UUID | ⚠️ TBD |
| `created_at` | timestamp | |

### ⚙️ Business Rules

- Setiap pembayaran tagihan otomatis buat record transaksi `income`
- Pengeluaran operasional buat record transaksi `expense`
- Transaksi tidak bisa dihapus, hanya bisa di-void/cancel dengan alasan

### ❗ GAP / TBD

- [ ] Apakah sistem pakai double-entry accounting (debit/kredit)?
- [ ] Apakah ada approval flow untuk transaksi besar?
- [ ] Kategori transaksi expense — apa saja?

---

## 3. Cashbox (Kas)

### 📌 Deskripsi
Manajemen kas fisik / rekening bank sekolah.

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `name` | string | Contoh: Kas Utama, BCA, Mandiri |
| `type` | enum | `cash` / `bank` |
| `bank_name` | string | ⚠️ nullable jika cash |
| `account_number` | string | ⚠️ nullable jika cash |
| `initial_balance` | decimal | Saldo awal |
| `current_balance` | decimal | Calculated dari transaksi |
| `is_active` | boolean | |

### ⚙️ Business Rules

- `current_balance` = `initial_balance` + semua income - semua expense
- Tidak bisa hapus cashbox yang sudah punya transaksi

### ❗ GAP / TBD

- [ ] Berapa jumlah kas/rekening yang biasa dikelola?
- [ ] Apakah ada transfer antar kas?
- [ ] Apakah ada opname kas (stock opname keuangan)?

---

## 4. Pembukuan

### 📌 Deskripsi
Laporan keuangan dan rekap pembukuan.

### 🔄 Flow

```
Semua transaksi masuk otomatis
    ↓
Admin/Staff bisa lihat:
    ├── Laporan harian
    ├── Laporan bulanan
    ├── Laporan per kategori
    └── Laporan per cashbox
    ↓
Export ke PDF / Excel (TBD)
```

### ❗ GAP / TBD

- [ ] Apakah perlu laporan neraca (balance sheet)?
- [ ] Apakah perlu laporan laba rugi?
- [ ] Format export: PDF? Excel? Keduanya?
- [ ] Siapa yang bisa akses laporan keuangan? (role)
- [ ] Apakah ada audit trail perubahan data keuangan?

---

## 5. Tabungan Siswa

### 📌 Deskripsi
Sistem tabungan khusus siswa (menabung di sekolah).

### 🔄 Flow

```
Siswa / Orang tua setor tabungan
    ↓
Admin/Staf input setoran + nominal
    ↓
Saldo tabungan siswa bertambah
    ↓
Siswa bisa tarik tabungan (dengan persetujuan) — TBD
    ↓
Rekap tabungan bisa dilihat siswa & orang tua
```

### 📝 Field — Tabungan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | |
| `balance` | decimal | Saldo saat ini |
| `academic_year_id` | UUID | |

### 📝 Field — Riwayat Tabungan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `saving_id` | UUID | |
| `type` | enum | `deposit` / `withdrawal` |
| `amount` | decimal | |
| `date` | date | |
| `notes` | text | |
| `recorded_by` | UUID | |

### ❗ GAP / TBD

- [ ] Apakah tabungan bisa dipakai untuk bayar tagihan?
- [ ] Apakah tabungan berbunga?
- [ ] Apakah orang tua bisa setor via transfer? Atau harus datang?
- [ ] Apakah tabungan bisa dicairkan kapan saja atau hanya di akhir tahun?

---

## 🏗️ Struktur Tabel (Summary)

```
billing_templates
  └── student_billings
        └── transactions

cashboxes
  └── transactions

student_savings
  └── saving_transactions
```

---

## ❗ GAP SUMMARY — Modul Keuangan

| Item | Status | Prioritas |
|------|--------|-----------|
| Double-entry accounting? | ❌ TBD | High |
| Payment gateway integrasi | ❌ TBD | High |
| Denda keterlambatan | ❌ TBD | Medium |
| Diskon/beasiswa flow | ❌ TBD | Medium |
| Format laporan keuangan | ❌ TBD | Medium |
| Tabungan → bayar tagihan | ❌ TBD | Medium |
| Partial payment dasar | ✅ ACTIVE | Low |
