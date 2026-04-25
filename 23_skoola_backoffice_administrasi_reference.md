# Referensi Skoola Backoffice - Modul Administrasi

Status: `REFERENCE`
Sumber: demo Skoola Backoffice (`https://demo.skoolacloud.id`) pada 25 April 2026.
Catatan: eksplorasi dilakukan baca-saja untuk meniru struktur fitur, bukan menyalin kode/brand. UI browser manual sempat menampilkan area kosong di tool, sehingga struktur menu dan halaman dibaca dari respons HTML setelah login.

## Ringkasan Menu Administrasi

Menu `Administrasi` di Skoola berisi kelompok fitur operasional non-akademik yang berhubungan dengan tagihan, inventaris, pengumuman, donasi, WhatsApp, dan buku tamu.

Struktur menu yang terbaca:

- `Tagihan`
  - `Data Tagihan` (`/administration/invoice/list`)
  - `Buat/Import Tagihan` (`/administration/invoice/create`)
  - `Laporan Pembayaran` (`/administration/invoice/payment`)
  - `Rekap Pembayaran` (`/administration/invoice/recap`)
  - `Tunggakan` (`/administration/invoice/debt`)
- `Inventaris`
  - `Riwayat` (`/administration/inventory/history`)
  - `Barang` (`/administration/inventory/item`)
- `Pengumuman`
  - `Pengumuman` (`/administration/announcement`)
  - `Template Pengumuman` (`/administration/announcement/template`)
- `Donasi` (`/administration/donation`)
- `Whatsapp` (`/administration/whatsapp`)
- `Buku Tamu` (`/administration/guest-book`)

## Pola Umum Halaman

Pola halaman yang terlihat dari beberapa subfitur:

- Header halaman memakai judul dan breadcrumb singkat.
- Konten utama memakai card tabel dengan tombol aksi utama di kanan atas.
- Tabel memakai fitur search, filter dropdown, pagination, sorting, pilihan jumlah baris, dan export table.
- Form tambah/edit banyak muncul sebagai modal, bukan halaman penuh.
- Aksi hapus memakai modal konfirmasi.
- Beberapa halaman memakai Livewire component dan query state di URL.

## Detail Fitur

### Tagihan

Subfitur:

- `Data Tagihan`: daftar tagihan; ada tombol `Buat Tagihan`; tabel berisi tanggal dan data tagihan.
- `Buat/Import Tagihan`: alur pembuatan atau import tagihan massal.
- `Laporan Pembayaran`: laporan pembayaran per tagihan/transaksi.
- `Rekap Pembayaran`: ringkasan pembayaran.
- `Tunggakan`: daftar tagihan belum lunas.

Implikasi untuk Cendekia:

- Pisahkan master tagihan, penerbitan tagihan, pembayaran, rekap, dan tunggakan.
- Tagihan sebaiknya bisa dibuat manual dan massal/import.
- Data pembayaran perlu punya status, nominal, tanggal, metode, invoice/ref, dan relasi anggota/siswa.

### Inventaris

Subfitur:

- `Barang`: data barang inventaris; tombol `Tambah Barang`; tabel mendukung filter instansi, operator, kategori; kolom yang terbaca mencakup instansi, operator, kategori, nama, gambar, barcode, masuk, keluar, harga, total harga, dan aksi.
- `Riwayat`: mutasi stok inventaris; tombol tambah riwayat; filter status dan barang; kolom mencakup tanggal, barang, stok, status, dan aksi; form tambah berisi tanggal, barang, stok, status.

Implikasi untuk Cendekia:

- Butuh master barang inventaris dan kategori.
- Stok tidak hanya disimpan sebagai angka akhir, tetapi juga riwayat masuk/keluar.
- Barang dapat punya foto, barcode, harga satuan, total nilai, dan audit operator.

### Pengumuman

Subfitur:

- `Pengumuman`: daftar pengumuman; mendukung aksi tampil, arsip, dan hapus; data contoh memuat title, thumbnail, description rich text, office target, status, published_at, priority, recipient_type, recipient_roles, recipient_filters.
- `Template Pengumuman`: template pesan/pengumuman yang bisa dipakai ulang.

Implikasi untuk Cendekia:

- Pengumuman sebaiknya mendukung status draft/published/archive.
- Target penerima perlu fleksibel: semua, role tertentu, filter tertentu, atau instansi tertentu.
- Template konten berguna untuk komunikasi berulang.

### Donasi

Subfitur:

- `Donasi`: daftar program donasi; tombol `Tambah Program Donasi`; tabel general dan nominal terbaca dari Livewire metadata.
- Kolom yang terbaca mencakup instansi, title, terkumpul, start_date, end_date, amount, quota, nominal, dan aksi.

Implikasi untuk Cendekia:

- Program donasi perlu punya periode, target/kuota, nominal pilihan, total terkumpul, dan status publikasi.
- Pembayaran donasi sebaiknya terhubung ke modul transaksi/keuangan.

### Whatsapp

Subfitur:

- `Whatsapp`: halaman komunikasi WhatsApp; ada tombol `Buat Pesan`, tab `Riwayat`, modal `Sinkronisasi Whatsapp`, dan modal `Kirim Pesan Whatsapp`.
- State yang terbaca mencakup online/connecting/disconnected, barcode sync, template, nomor telepon, pesan, tanggal/filter riwayat.

Implikasi untuk Cendekia:

- Modul WhatsApp bisa dimulai sebagai riwayat pesan + kirim pesan manual.
- Sinkronisasi device/QR dan template pesan bisa ditunda sampai integrasi provider dipilih.
- Perlu status pengiriman dan audit pesan.

### Buku Tamu

Subfitur:

- `Buku Tamu`: daftar buku tamu; tombol `Tambah Buku Tamu`; search dan filter tanggal dari/sampai.
- Kolom yang terbaca mencakup instansi, pic_name, purpose, institution_origin, date, jumlah_orang, created_by, dan aksi.

Implikasi untuk Cendekia:

- Modul buku tamu bisa dibuat sebagai CRUD sederhana dengan filter tanggal.
- Field minimal: tanggal, nama PIC/tamu, asal instansi, keperluan, jumlah orang, pencatat, catatan opsional.

## Prioritas Implementasi Cendekia

Saran urutan agar tidak terlalu besar:

1. `Tagihan` dasar: jenis tagihan, penerbitan tagihan, daftar tagihan, status lunas/belum lunas.
2. `Laporan Pembayaran` dan `Tunggakan` sederhana.
3. `Inventaris Barang` + `Riwayat Stok`.
4. `Pengumuman` + template.
5. `Buku Tamu`.
6. `Donasi`.
7. `Whatsapp` setelah provider dan model biaya/integrasi jelas.

## Batasan Referensi

- Referensi ini hanya memetakan fitur dan pola UX, bukan menyalin implementasi internal.
- Beberapa detail halaman belum diklik manual karena tampilan Chrome otomatis blank, tetapi menu dan metadata halaman berhasil dibaca dari HTML respons aplikasi.
