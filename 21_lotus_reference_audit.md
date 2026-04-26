# 21 — Lotus/Skoola Reference Audit

> **Status:** Draft reference
> **Last Updated:** 2026-04-26
> **Source:** `/Users/User/Desktop/lotus`
> **Purpose:** Ringkasan referensi visual dan struktur fitur dari contoh aplikasi Skoola/Lotus agar build Cendekia punya arah produk yang jelas tanpa menyalin mentah UI lama.

---

## Prinsip Pemakaian Referensi

Referensi ini dipakai sebagai inspirasi alur dan cakupan fitur, bukan sebagai source of truth implementasi.

Urutan prioritas tetap:

1. code aktif Cendekia
2. `AGENT_START_HERE.md`
3. `15_initial_setup_progress.md`
4. `16_testing_documentation.md`
5. dokumen konsep modul aktif
6. referensi Lotus/Skoola ini

Jika referensi Lotus bertentangan dengan arsitektur Cendekia, ikuti arsitektur Cendekia.

---

## File Referensi yang Dibaca

### Animated WebP

- `/Users/User/Desktop/lotus/skoola_login_exploration_1777096873978.webp`
  - canvas: `1634 x 1092`
  - jumlah frame: `526`
  - estimasi durasi: `52.6 detik`
  - isi utama: website publik PPDB/Yayasan
- `/Users/User/Desktop/lotus/skoola_comprehensive_audit_1777097273230.webp`
  - canvas: `1634 x 1092`
  - jumlah frame: `4985`
  - estimasi durasi: `498.5 detik`
  - isi utama: admin backoffice, terutama halaman `Limit Harian Kartu`

### Extracted Frame Folder

- `/Users/User/Desktop/lotus/frames`
  - jumlah file WebP: `4985`
  - pola nama: `frame_0001.webp` sampai `frame_4985.webp`
  - ukuran total: sekitar `75 MB`
  - mayoritas frame adalah loading/transition atau perubahan kecil
  - frame paling informatif dibaca lewat sampling visual dan OCR dari frame berukuran besar

### Dokumen Markdown

- `/Users/User/Desktop/lotus/Skoola_Master_Project_Document.md`
- `/Users/User/Desktop/lotus/skoola_structural_documentation.md`
- `/Users/User/Desktop/lotus/skoola_modules_audit.md`
- `/Users/User/Desktop/lotus/skoola_pm_backlog.md`
- `/Users/User/Desktop/lotus/skoola_pm_strategy.md`

---

## Website Publik PPDB

### Elemen yang Terlihat

- header gelap dengan logo di kiri
- tombol `Cek Kartu`
- tombol/profil user di kanan
- judul institusi: `YAYASAN SKOOLA CENDEKIA`
- hero/banner PPDB dengan gambar siswa
- informasi gelombang pendaftaran:
  - `Gelombang 1`: `11 Feb - 11 Apr 2025`
  - `Gelombang 2`: `20 Apr - 20 Jun 2025`
- daftar syarat pendaftaran:
  - Surat Keterangan Lulus (SKL)
  - Scan Kartu Keluarga
  - Scan Ijazah jenjang sebelumnya
  - Scan Akta Kelahiran
- CTA WhatsApp dengan nomor PIC
- panel statistik:
  - Guru
  - Staff
  - Siswa
- panel sosial media

### Arah Adaptasi Cendekia

Website PPDB Cendekia sebaiknya menjadi landing publik per instansi, bukan hanya form kosong.

Komponen minimal:

1. profil instansi
2. status PPDB dan tahun ajaran
3. banner/hero pendaftaran
4. gelombang dan jadwal aktif
5. alur pendaftaran
6. program/jalur khusus jika ada
7. persyaratan
8. informasi kontak dan WhatsApp PIC
9. tombol `Daftar Sekarang`
10. tombol atau link `Cek Status Pendaftaran`

Komponen tambahan setelah MVP:

- statistik ringan lembaga
- sosial media
- galeri atau highlight sekolah
- FAQ pendaftaran
- tracking kunjungan/analitik

---

## Form Lamar / Form Pendaftaran PPDB

Istilah user: `form lamar`.

Di Cendekia istilah teknis yang lebih konsisten:

- UI publik: `Formulir Pendaftaran`
- admin: `Data Pendaftar`
- model/service: `PpdbRegistration`

### Struktur Form MVP

Form publik perlu cukup lengkap untuk dipakai sekolah menerima calon siswa, tetapi belum perlu jadi seluruh sistem daftar ulang.

Bagian form yang disarankan:

1. Pilihan instansi dan tahun ajaran
2. Pilihan gelombang atau jalur/program
3. Data calon siswa
4. Data orang tua/wali
5. Kontak aktif
6. Asal sekolah
7. Upload dokumen wajib
8. Persetujuan data
9. Submit pendaftaran
10. Halaman sukses dengan nomor pendaftaran

### Field Minimum

- nama lengkap calon siswa
- NIK atau nomor identitas bila dipakai sekolah
- jenis kelamin
- tempat lahir
- tanggal lahir
- alamat
- asal sekolah
- nama orang tua/wali
- nomor WhatsApp orang tua/wali
- email opsional
- pilihan instansi
- pilihan tahun ajaran
- pilihan program/jalur bila tersedia
- dokumen persyaratan

### Output Setelah Submit

Setelah submit, sistem wajib membuat:

- nomor pendaftaran unik
- status awal pendaftar
- snapshot instansi/tahun ajaran/jalur
- metadata dokumen upload
- audit/log ringan jika dibutuhkan

---

## Backoffice Admin — Limit Harian Kartu

Walaupun fokus terdekat adalah `Anggota`, video kedua memberi arah visual admin.

### Elemen UI yang Terlihat

- sidebar kiri dengan ikon dan label
- topbar gelap/navy
- search global `Cari Anggota`
- tombol `Training`
- ikon notifikasi
- tombol profil
- header halaman dan breadcrumb
- card besar untuk data
- filter chip aktif berwarna ungu
- tombol `Filter` dengan badge jumlah filter
- dropdown jumlah data per halaman
- search tabel
- tabel dengan checkbox bulk select
- sort indicator pada kolom

### Struktur Modul Sidebar

- Dashboard
- Anggota
- Administrasi
- Keuangan
- Kartu
- Akademik

Struktur ini selaras dengan dokumentasi lama Cendekia, tetapi implementasi aktif tetap mengikuti `AdminNavigation`.

### Arah Adaptasi Cendekia

Admin Cendekia tidak perlu meniru glow/blur referensi terlalu kuat. Pakai baseline admin Cendekia:

- tenang
- jelas
- readable
- tabel scan-friendly
- filter dekat data
- action jelas
- loading/empty/error state tersedia

---

## Backoffice Admin — Bacaan Frame Folder

Folder frame memperlihatkan cakupan backoffice yang lebih luas dari sekadar `Limit Harian Kartu`.

### Modul dan Halaman yang Terlihat

#### PPDB / Anggota

- `Pengaturan Web`
  - breadcrumb: `Dashboard / Anggota / PPDB / Pengaturan Web`
  - filter utama: pilihan `Instansi`
  - tab: `Profil`, `Beranda`, `Jadwal`, `Status Kustom`, `Formulir Standar`, `Formulir Kustom`, `Program Khusus`, `Persyaratan`, `Informasi`, `Daftar Ulang`, `Analitik`, `Kunjungi Website`
  - field profil yang terlihat: `Judul Web`, `No Telp Lembaga`, `Alamat Lembaga`, `Email Lembaga`, `Nama PIC Pendaftaran`, logo/foto lembaga
- `Data Pendaftar`
  - ringkasan kartu: total pendaftar, status pendaftaran, status lainnya
  - status yang terlihat: `Daftar Baru`, `Daftar Ulang`, `Diterima`, `Tidak Diterima`, `Mengundurkan Diri`, `Seleksi CBT`, `Tahap Administrasi`, `Tahap Seleksi`
  - aksi: `Import Pendaftar`, `Excel`, filter chip aktif, search tabel
  - kolom yang terlihat: nomor pendaftar, status, pembayaran, penyelesaian pendaftaran, nama

#### Administrasi

- `Buat Tagihan`
  - tab/segmen: `Satuan`, `Massal`
  - panel paralel: `Buat Tagihan` dan `Import Data Tagihan`
  - field yang terlihat: `Instansi`, `Nomor Kartu`, `Tipe Anggota`, `Jenis Tagihan`, `Jumlah Tagihan`, `Tag`, `Catatan`
  - aksi: `Buat Tagihan`, `Download Template Tagihan`, `Import Tagihan`, `Log Import`
- `Tunggakan Pembayaran`
  - filter chip aktif, tombol `Excel`, search, dropdown jumlah baris
  - kolom yang terlihat: `Nama`, `Nomor Kartu`, `Tipe Anggota`, `Kelas`, `Instansi`, daftar tunggakan
  - tunggakan tampil sebagai badge merah per jenis tagihan, misalnya `SPP`, `Daftar Ulang`, `Uang Baju`, `Biaya Buku`
- `Inventaris`
  - form `Tambah Barang Baru` memuat `Foto Barang`, `Data Barang`, `Instansi`, `PIC`, `Kategori`, `Lokasi`, `Nama Barang`, `Harga`, `Kode Barang`, `No. Registrasi`, `Tipe Mesin`, `Tahun Pembuatan`, `Merk`, `Nomor Mesin/Rangka`
  - `Data Riwayat Inventaris` memuat ringkasan stok dan riwayat masuk/keluar dengan tombol `Excel` dan `Tambah Riwayat`

#### Keuangan

- `Transaksi`
  - input utama: `Masukan Nomor Kartu atau Nama`
  - panel `Transaksi Terakhir` berisi nama, nominal, metode pembayaran, dan waktu relatif
- `CazhBox`
  - hero informasi `FlexyCazh`
  - kartu saldo `CazhBox Tersedia`
  - aksi utama: `Isi Saldo`, `Tarik Saldo`
  - tabel `Riwayat Transaksi CazhBox`
- `Pembukuan / Riwayat Jurnal`
  - aksi: `Excel`, `Entri Jurnal`
  - tipe transaksi yang terlihat: `Pemasukan`, `Pengeluaran`, `Penyesuaian`
  - contoh akun: `Kas`, `Hibah Simpan`, `Tabungan Pada Bank`, `Beban Operasional`, `Persediaan Barang`
- `Tabungan / Daftar Rekening`
  - stat card: jumlah rekening dan total saldo tabungan
  - aksi: `Excel`, `Buat Rekening`
  - kolom: `Nama Penabung`, `Nomor Kartu`, `Nomor Rekening`, `Saldo`, `Produk`, `Instansi`, `Dibuat Oleh`

#### Kartu

- `Limit Harian Kartu`
  - tabel anggota dengan `Nama`, `No Kartu`, `Jenis Anggota`, `Instansi`, `Limit Transaksi Harian`, `Limit Penarikan`
  - submenu yang terlihat: `Limit Harian Kartu`, `Isi Kartu`, `Riwayat Isi Kartu`, `Penarikan Saldo`, `Riwayat Penarikan Saldo`, `Kehilangan Kartu`

#### Akademik

- `Presensi Mapel / Rekap Guru`
  - tabel guru dengan `Instansi`, `Nama`, `No Kartu`, `Total Waktu Mengajar`
  - aksi baris `Aksi`
- `Presensi Harian / Rekap Siswa`
  - filter bulan/tahun
  - kolom: `Bulan - Tahun`, `Instansi`, `Nama`, `No Kartu`, `Kelas`, `Hadir`, `Izin`, `Sakit`, `Alfa`, `Terlambat`
- `Presensi Harian / Rekap Guru & Staff`
  - struktur mirip rekap siswa, tetapi memakai tipe guru/staf dan total presensi per kategori

### Pola UI yang Dapat Diadaptasi

- header halaman gelap dengan title besar dan breadcrumb langsung di bawahnya
- sidebar module-first dengan ikon besar dan label singkat
- submenu dibuka sebagai panel flyout/kelompok item di area sidebar
- halaman kerja memakai card putih besar di atas latar terang
- aksi export `Excel` konsisten di kanan atas card/tabel
- tombol aksi utama memakai ikon plus atau ikon simpan
- filter aktif divisualkan sebagai chip ungu dengan tombol hapus
- tombol `Filter` menampilkan badge jumlah filter aktif
- tabel memakai avatar inisial untuk anggota dan badge status berwarna
- nominal/tunggakan yang perlu perhatian ditampilkan sebagai badge merah
- halaman kompleks memakai split panel atau tab supaya form tidak terlalu panjang dalam satu alur

### Adaptasi Untuk Cendekia

- Pertahankan bahasa dan struktur Cendekia yang sudah ada; jangan menyalin istilah vendor seperti `CazhBox` secara langsung.
- Untuk Cendekia, `Keuangan` tetap harus dipisahkan antara ringkasan read-only, transaksi kas, jurnal, tabungan, dan rekonsiliasi.
- Untuk `Administrasi > Tagihan`, referensi menguatkan keputusan memecah halaman menjadi data tagihan, buat/import, laporan pembayaran, rekap, dan tunggakan.
- Untuk `PPDB`, referensi menguatkan tab Pengaturan Web yang sudah aktif dan kebutuhan dashboard `Data Pendaftar` dengan ringkasan status.
- Untuk `Akademik`, presensi sebaiknya dipetakan terpisah antara presensi harian, presensi mapel, rekap siswa, rekap guru/staf, tugas, dan kalender akademik.
- Visual Cendekia tetap harus lebih rapi, ringan, dan readable daripada referensi yang banyak memakai efek glow/blur.

---

## Modul Produk dari Dokumen Lotus

Dokumen Lotus memetakan modul besar berikut:

1. Dashboard
2. Anggota
3. Administrasi
4. Keuangan
5. Kartu Pintar
6. Akademik

Untuk Cendekia, fokus urutan kerja saat ini dikunci ke:

1. `Anggota`
2. `PPDB Pengaturan Web`
3. `Website PPDB publik`
4. `Formulir Pendaftaran`
5. `Data Pendaftar`
6. baru lanjut modul lain

---

## Mapping ke Cendekia Saat Ini

| Area Referensi | Status Cendekia | Catatan |
|---|---|---|
| Login/Admin shell | ACTIVE | Sudah ada Breeze session auth dan shell admin |
| Siswa | PARTIAL | Halaman ada, perlu hardening sampai siap dipakai PPDB |
| Guru | PARTIAL | Halaman ada, perlu finalisasi master data dan account link |
| Staf | PARTIAL | Halaman ada, perlu finalisasi master data dan account link |
| PPDB Pengaturan Web | PARTIAL | Banyak tab sudah aktif, perlu dirapikan end-to-end |
| Website PPDB publik | PARTIAL | Route dan controller ada, perlu tampilan final dan data lengkap |
| Form Pendaftaran | PARTIAL | Route dan service ada, perlu flow lengkap dan upload dokumen |
| Data Pendaftar | PARTIAL | Halaman ada, perlu workflow seleksi/detail/status |
| Pembayaran PPDB | DRAFT | Menu ada, konsep awal ada, implementasi belum matang |
| Daftar Ulang | TBD | Perlu dibahas setelah pendaftaran dan data pendaftar stabil |
| Kartu Limit Harian | TBD | Referensi UI ada, bukan prioritas sebelum Anggota/PPDB selesai |

---

## Keputusan Untuk Fase Terdekat

Karena target user adalah menyelesaikan `Anggota` dulu sampai lengkap untuk mendukung PPDB, urutan implementasi yang disarankan:

1. rapikan foundation master anggota
2. selesaikan Siswa/Guru/Staf sebagai data operasional
3. finalkan Pengaturan Web PPDB per instansi
4. finalkan website publik PPDB
5. finalkan form pendaftaran publik
6. finalkan Data Pendaftar admin
7. baru masuk pembayaran/daftar ulang/alumni/pengkinian data

---

## Catatan Risiko

- Referensi Lotus tampak sudah punya cakupan produk luas; jangan langsung membangun semua modul.
- Modul Keuangan, Kartu, dan Pembayaran PPDB berisiko tinggi karena menyentuh uang/saldo/limit.
- PPDB harus tetap permission-first pada admin.
- Form publik harus divalidasi ketat dan tidak boleh percaya input client.
- Upload dokumen harus mengikuti disk storage Cendekia dan batas ukuran/jenis file.
