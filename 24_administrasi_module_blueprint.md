# Blueprint Modul Administrasi

Status: `ACTIVE FOUNDATION - TAGIHAN PAYMENT LEDGER VOID + FINANCE READ ONLY`
Tanggal: 26 April 2026

## Scope Aktif

Modul Administrasi yang sekarang aktif di Cendekia:

- `Tagihan`
- `Inventaris`
- `Pengumuman`
- `Donasi`
- `Whatsapp`
- `Buku Tamu`

## Hasil Implementasi Fondasi

### 1. Data Layer

Tabel yang ditambahkan:

- `administration_invoices`
- `administration_invoice_payments`
- `inventory_categories`
- `inventory_items`
- `inventory_movements`
- `announcement_templates`
- `announcements`
- `donation_programs`
- `whatsapp_messages`
- `guest_books`

### 2. Permission Layer

Permission baru:

- `administration.invoices.view`
- `administration.invoices.manage`
- `administration.inventory.view`
- `administration.inventory.manage`
- `administration.announcements.view`
- `administration.announcements.manage`
- `administration.donations.view`
- `administration.donations.manage`
- `administration.whatsapp.view`
- `administration.whatsapp.manage`
- `administration.guest-books.view`
- `administration.guest-books.manage`

### 3. UI Layer

Semua menu Administrasi sekarang sudah punya route dan halaman admin.

Route utama:

- `administration.invoices.index`
- `administration.inventory.index`
- `administration.announcements.index`
- `administration.donations.index`
- `administration.whatsapp.index`
- `administration.guest-books.index`

Subroute Tagihan:

- `administration.invoices.index` — Data Tagihan
- `administration.invoices.create` — Buat/Import Tagihan
- `administration.invoices.template` — Template CSV import tagihan
- `administration.invoices.payments` — Laporan Pembayaran
- `administration.invoices.recap` — Rekap Pembayaran
- `administration.invoices.debts` — Tunggakan

## Desain Domain

### Tagihan
- fokus aktif: daftar tagihan, status, nominal, jatuh tempo, relasi siswa/instansi
- subfitur aktif: Data Tagihan, Buat/Import Tagihan, Laporan Pembayaran, Rekap Pembayaran, dan Tunggakan
- Data Tagihan: filter cepat semua/tunggakan/lunas/draft, rekap terkumpul/sisa, dan catat pembayaran cepat
- Buat/Import Tagihan: form penerbitan tagihan manual, template unduhan CSV, upload file CSV, preview CSV, validasi per baris, dan import massal tagihan
- Laporan Pembayaran: ringkasan pembayaran terbaru, kanal pembayaran, nominal diterima, dan status rekonsiliasi awal
- Laporan Pembayaran: menampilkan transaksi aktif dan transaksi void untuk audit, termasuk alasan pembatalan dan user pencatat
- Rekap Pembayaran: agregasi bulanan total tagihan, terbayar, sisa, dan tingkat koleksi
- Tunggakan: daftar tagihan overdue/belum lunas dengan umur tunggakan dan prioritas tindak lanjut
- pembayaran bertahap/cicilan fase awal dicatat sebagai ledger pada `administration_invoice_payments`
- koreksi pembayaran fase awal dilakukan lewat void ledger append-only, bukan hapus baris pembayaran
- koneksi awal ke modul Keuangan tersedia sebagai jurnal otomatis dari pembayaran tagihan dan void pembayaran
- cakupan berikutnya: export Excel/PDF, aturan cicilan final, approval pembayaran multi-level, dan koneksi penuh ke modul keuangan

### Inventaris
- fokus awal: master barang, kategori, lokasi, stok, dan riwayat mutasi
- cakupan berikutnya: barcode scanning, depresiasi aset, peminjaman, stock opname

### Pengumuman
- fokus awal: judul, isi, status, prioritas, target penerima, template
- cakupan berikutnya: thumbnail, rich text builder, attachment, notifikasi multi-channel

### Donasi
- fokus awal: program, target, nominal opsi, terkumpul, periode
- cakupan berikutnya: transaksi donasi, publikasi landing, kuitansi, approval

### Whatsapp
- fokus awal: draft pesan, jadwal, status kirim
- cakupan berikutnya: device sync, template resmi, broadcast, receipt callback

### Buku Tamu
- fokus awal: kunjungan, PIC, asal instansi, keperluan, jumlah tamu
- cakupan berikutnya: check-in/check-out, cetak badge, foto kunjungan, pelaporan

## Tahap Lanjut yang Disarankan

1. Tambah audit log eksplisit per entitas Administrasi.
2. Tambah export Excel/PDF setelah query dan filter final stabil.
3. Tentukan aturan approval pembayaran multi-level dan rekonsiliasi bank/kas.
4. Sambungkan `Donasi` dan `Tagihan` ke modul keuangan transaksi penuh saat transaksi mulai dipakai real.
5. Jika file `.xlsx` wajib diproses langsung, tambahkan parser spreadsheet resmi; baseline aktif sekarang memakai CSV kompatibel Excel.
