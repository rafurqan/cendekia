# 05 — Modul Kartu

> **Fungsi:** Sistem kartu siswa (kemungkinan e-money / RFID)
> **Status:** Draft — ⚠️ Perlu klarifikasi hardware
> **Last Updated:** 2025

---

## ⚠️ Asumsi Saat Ini

Kartu siswa = kartu dengan **saldo digital** (e-money sekolah).
Bisa dipakai untuk:
- Bayar di kantin / koperasi sekolah
- Bayar tagihan (opsional)
- Presensi (jika ada RFID reader)

> ❗ **Perlu konfirmasi:** Apakah ada hardware fisik (RFID reader)? Atau hanya sistem digital?

---

## 📋 Daftar Sub-Modul

1. [Kartu Siswa](#1-kartu-siswa)
2. [Top-up Saldo](#2-top-up-saldo)
3. [Penarikan](#3-penarikan)
4. [Riwayat Transaksi Kartu](#4-riwayat-transaksi-kartu)
5. [Limit Harian](#5-limit-harian)
6. [Kartu Hilang](#6-kartu-hilang)

---

## 1. Kartu Siswa

### 📌 Deskripsi
Setiap siswa aktif memiliki 1 kartu yang terasosiasi dengan akun mereka.

### 🔄 Flow Pembuatan Kartu

```
Siswa aktif terdaftar di sistem
    ↓
Admin generate / cetak kartu siswa
    ↓
Kartu di-assign ke siswa (scan / input nomor kartu)
    ↓
Kartu aktif → siswa bisa top-up dan transaksi
```

### 📝 Field — Kartu Siswa

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `student_id` | UUID | FK ke siswa |
| `card_number` | string | Nomor kartu unik (RFID UID atau custom) |
| `balance` | decimal | Saldo saat ini |
| `daily_limit` | decimal | Batas belanja per hari |
| `status` | enum | `active` / `blocked` / `lost` / `expired` |
| `issued_at` | date | Tanggal kartu diterbitkan |
| `expired_at` | date | ⚠️ TBD — apakah kartu kadaluarsa? |
| `blocked_at` | timestamp | Nullable |
| `blocked_reason` | string | Nullable |
| `created_by` | UUID | |

### ⚙️ Business Rules

- 1 siswa hanya punya 1 kartu aktif pada satu waktu
- Kartu yang hilang diblokir sebelum kartu baru diterbitkan
- Saldo kartu lama bisa dipindahkan ke kartu baru (TBD)
- Kartu tidak bisa digunakan jika status bukan `active`

### ❗ GAP / TBD

- [ ] Apakah kartu fisik pakai RFID/NFC? Atau hanya nomor/QR?
- [ ] Apakah ada biaya cetak kartu?
- [ ] Apakah kartu expired per tahun ajaran?
- [ ] Saldo sisa di akhir tahun — dicarikan atau dipindahkan?

---

## 2. Top-up Saldo

### 📌 Deskripsi
Penambahan saldo kartu siswa.

### 🔄 Flow

```
Orang tua / Siswa datang ke loket / atau via app
    ↓
Input nominal top-up
    ↓
Pembayaran:
    ├── Tunai → Admin input manual
    └── Transfer / Payment Gateway → otomatis (TBD)
    ↓
Saldo kartu bertambah
    ↓
Notifikasi ke orang tua & siswa
```

### 📝 Field — Riwayat Top-up

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `card_id` | UUID | |
| `student_id` | UUID | |
| `amount` | decimal | Nominal top-up |
| `payment_method` | enum | `cash` / `transfer` / `gateway` |
| `reference_number` | string | Nomor referensi (untuk transfer) |
| `status` | enum | `pending` / `success` / `failed` |
| `recorded_by` | UUID | Admin yang input |
| `created_at` | timestamp | |

### ❗ GAP / TBD

- [ ] Apakah ada top-up minimum / maksimum?
- [ ] Apakah orang tua bisa top-up mandiri via app tanpa ke sekolah?
- [ ] Payment gateway apa yang akan dipakai?
- [ ] Apakah top-up lewat kartu saldo sekolah masuk ke cashbox tertentu?

---

## 3. Penarikan

### 📌 Deskripsi
Pencairan / pengambilan saldo kartu (jika diizinkan).

### 🔄 Flow

```
Siswa / Orang tua ajukan penarikan
    ↓
Admin verifikasi identitas
    ↓
Admin approve penarikan
    ↓
Saldo kartu berkurang
    ↓
Uang diserahkan tunai / transfer
```

### 📝 Field — Riwayat Penarikan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `card_id` | UUID | |
| `student_id` | UUID | |
| `amount` | decimal | |
| `reason` | text | Alasan penarikan |
| `status` | enum | `pending` / `approved` / `rejected` |
| `approved_by` | UUID | |
| `approved_at` | timestamp | |
| `notes` | text | |

### ❗ GAP / TBD

- [ ] Apakah penarikan bebas kapan saja atau hanya di periode tertentu?
- [ ] Apakah ada biaya administrasi penarikan?
- [ ] Siapa yang bisa approve penarikan? Admin saja atau ada level approval?

---

## 4. Riwayat Transaksi Kartu

### 📌 Deskripsi
Log semua penggunaan kartu (top-up, belanja, penarikan).

### 📝 Field

| Field | Tipe | Keterangan |
|-------|------|------------|
| `id` | UUID | |
| `card_id` | UUID | |
| `type` | enum | `topup` / `payment` / `withdrawal` / `refund` |
| `amount` | decimal | |
| `balance_before` | decimal | Saldo sebelum transaksi |
| `balance_after` | decimal | Saldo setelah transaksi |
| `merchant` | string | Nama tempat (kantin, koperasi, dll) ⚠️ TBD |
| `reference_id` | UUID | FK ke tagihan/topup/dll |
| `created_at` | timestamp | |

### ❗ GAP / TBD

- [ ] Apakah ada fitur merchant / POS untuk kantin?
- [ ] Apakah transaksi kartu real-time atau batch?

---

## 5. Limit Harian

### 📌 Deskripsi
Batas maksimal penggunaan kartu per hari untuk kontrol pengeluaran siswa.

### 📝 Field (ada di tabel `cards`)

| Field | Tipe | Keterangan |
|-------|------|------------|
| `daily_limit` | decimal | Batas per hari |
| `daily_spent` | decimal | ⚠️ Dihitung realtime atau di-reset harian? |

### ⚙️ Business Rules

- Transaksi ditolak jika `daily_spent + nominal > daily_limit`
- `daily_spent` di-reset setiap hari pukul 00:00
- Orang tua bisa ubah limit harian (TBD)

### ❗ GAP / TBD

- [ ] Apakah limit harian bisa di-set berbeda per siswa atau default semua sama?
- [ ] Apakah ada notifikasi ke orang tua saat limit hampir habis?
- [ ] Apakah orang tua bisa ubah limit dari aplikasi?

---

## 6. Kartu Hilang

### 📌 Deskripsi
Proses penanganan kartu yang hilang atau rusak.

### 🔄 Flow

```
Siswa / Orang tua lapor kartu hilang
    ↓
Admin / Siswa blokir kartu (via app atau langsung)
    ↓
Kartu lama status: LOST (tidak bisa digunakan)
    ↓
Admin cetak kartu baru
    ↓
Saldo dipindahkan dari kartu lama ke kartu baru
    ↓
Kartu baru status: ACTIVE
```

### 📝 Field Tambahan

| Field | Tipe | Keterangan |
|-------|------|------------|
| `lost_reported_at` | timestamp | |
| `lost_reported_by` | UUID | Siswa atau admin |
| `replacement_card_id` | UUID | FK ke kartu baru |

### ❗ GAP / TBD

- [ ] Apakah ada biaya penggantian kartu?
- [ ] Apakah siswa bisa blokir kartu sendiri via mobile app?
- [ ] Berapa lama proses kartu baru?

---

## 🏗️ Struktur Tabel (Summary)

```
students
  └── cards (1:many — tapi hanya 1 active)
        ├── card_topups
        ├── card_withdrawals
        └── card_transactions
```

---

## ❗ GAP SUMMARY — Modul Kartu

| Item | Status | Prioritas |
|------|--------|-----------|
| Hardware RFID/NFC atau hanya digital? | ❌ TBD | Critical |
| Top-up mandiri via app (orang tua) | ❌ TBD | High |
| Payment gateway integrasi | ❌ TBD | High |
| Merchant / POS kantin | ❌ TBD | High |
| Limit harian bisa diubah orang tua | ❌ TBD | Medium |
| Biaya penggantian kartu hilang | ❌ TBD | Low |
| Saldo di akhir tahun ajaran | ❌ TBD | Medium |