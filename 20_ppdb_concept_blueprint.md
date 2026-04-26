# 20 — PPDB Concept Blueprint

> **Fungsi:** Dokumen kerja konsep PPDB sebelum implementasi final
> **Status:** Draft aktif
> **Last Updated:** 2026-04-26

---

## Tujuan Dokumen

Dokumen ini dipakai untuk mengunci konsep `PPDB` lebih dahulu sebelum implementasi dilanjutkan.

Prinsip yang dipakai:

- dokumentasi didahulukan
- implementasi PPDB lanjutan dikerjakan setelah konsepnya cukup jelas
- keputusan yang belum pasti tetap ditandai sebagai `TBD`
- area PPDB yang belum dibahas tuntas tetap diperlakukan sebagai baseline eksplorasi, bukan keputusan final produk

---

## Posisi PPDB di Produk

PPDB berada di modul `Anggota`.

Struktur admin yang sedang dipakai sekarang:

- `Pengaturan Web`
- `Data Pendaftar`
- `Pembayaran PPDB`

Untuk fase dokumentasi saat ini, fokus pembahasan baru pada area:

- `Pengaturan Web`

Area berikut belum dianggap selesai konsepnya:

- `Data Pendaftar`
- `Pembayaran PPDB`
- flow pendaftaran publik end-to-end
- flow seleksi sampai menjadi siswa aktif

---

## Prinsip Konsep yang Sudah Dikunci

### 1. PPDB Bersifat Per Instansi

Semua konfigurasi PPDB bersifat `per instansi`.

`Instansi` di sini berarti sekolah yang dimiliki/dioperasikan sendiri dalam ekosistem yang sama, misalnya:

- `SD A`
- `SMP A`
- `SMA A`

Implikasinya:

- setiap instansi punya konfigurasi PPDB sendiri
- data tab tidak boleh bercampur antar instansi
- setting website, jadwal, dan kebutuhan turunan lain harus mengikuti instansi yang sedang dipilih

### 2. Pembahasan dan Implementasi Dipisah

Mulai dari dokumen ini:

- konsep PPDB dibahas dan didokumentasikan lebih dahulu
- implementasi teknis tidak dianggap final sebelum dokumen PPDB cukup lengkap
- perubahan kode PPDB berikutnya sebaiknya mengikuti keputusan dalam dokumen ini dan dokumen turunannya

### 3. Permission Tetap Menjadi Fondasi

Semua area admin PPDB harus tetap `base on permissions`.

Rule umumnya:

- akses lihat harus dilindungi permission
- aksi tambah harus dilindungi permission
- aksi edit harus dilindungi permission
- aksi hapus harus dilindungi permission

Granularitas detail permission per subfitur masih bisa dirapikan nanti, tetapi proteksi backend tetap wajib.

### 4. Form Create dan Update Memakai Popup

Untuk area `Pengaturan Web`, jika sebuah tab memiliki form `create` atau `update` item, form tersebut diarahkan memakai `popup modal`, bukan panel inline permanen di samping daftar.

Rule ini dipakai agar:

- daftar utama tetap mudah discan
- fokus editing berada pada satu item
- layar `Pengaturan Web` tidak terlalu padat saat data bertambah

### 5. Bahasa UI Mengikuti Admin Baseline

Walaupun `Pengaturan Web` PPDB berbentuk workspace bertab dan bukan layar list master-data biasa, komponen visualnya tetap harus mengikuti baseline admin yang sama dengan modul `Siswa`, `Guru`, dan `Staf`.

Bagian yang harus diseragamkan:

- tombol aksi utama
- tombol aksi baris
- badge status
- switch/toggle
- loading overlay
- modal surface

Yang boleh tetap berbeda:

- susunan halaman bertab
- pembagian area per tab
- form inline yang memang bersifat pengaturan langsung seperti `Profil` dan `Formulir Standar`

---

## Ruang Lingkup Dokumentasi Saat Ini

Dokumen ini baru mengunci konsep awal untuk tab:

1. `Profil`
2. `Beranda`
3. `Jadwal`
4. `Formulir Standar`
5. `Formulir Kustom`
6. `Program Khusus`
7. `Persyaratan`
8. `Informasi`
9. `Daftar Ulang`
10. `Status Kustom`
11. `Analitik`
12. `Data Pendaftar`

Dengan ini, seluruh tab pada area `Pengaturan Web` sudah memiliki keputusan konsep awal, walaupun beberapa di antaranya masih menyimpan detail lanjutan yang belum final.

---

## Konsep Pengaturan Web PPDB

### A. Profil

Tab `Profil` diperlakukan sebagai `informasi profil website PPDB per instansi`.

Semua field di tab ini tetap berada di `Profil`, termasuk field yang sifatnya operasional ringan.

Field yang saat ini dianggap sah berada di `Profil`:

- judul web
- logo
- nama instansi
- no telepon lembaga
- email lembaga
- alamat lembaga
- nama PIC pendaftaran
- nomor WhatsApp PIC
- status PPDB
- tahun ajaran
- urutan PPDB
- URL website PPDB

Catatan:

- walaupun `status PPDB`, `tahun ajaran`, dan `urutan PPDB` tidak murni bersifat informatif, sementara ini ketiganya tetap dianggap bagian dari `Profil`
- data di tab lain tidak boleh menumpang ke `Profil`

### B. Beranda

Tab `Beranda` berisi `alur pendaftaran` yang tampil di website PPDB per instansi.

Setiap item alur pendaftaran memiliki elemen berikut:

- nomor atau urutan yang bisa diatur
- nama tahapan
- deskripsi
- ilustrasi
- status aktif/nonaktif

Aturan `Beranda` yang sudah dikunci:

- ilustrasi bisa berupa `upload gambar`, atau
- ilustrasi bisa berupa `URL lottie`
- status aktif/nonaktif harus memakai `switch button`, bukan checkbox biasa
- item bisa `tambah`
- item bisa `edit`
- item bisa `hapus`
- urutan tahapan bisa diatur dari form item
- tahapan aktif pada Beranda menjadi sumber timeline publik dan opsi status pendaftar di `Data Pendaftar`
- tahapan nonaktif tetap tersimpan tetapi tidak tampil di timeline publik dan tidak menjadi opsi status admin

Struktur tampilan admin yang diharapkan:

- ada tombol `Tambah`
- ada daftar item alur pendaftaran per instansi
- setiap baris menampilkan informasi utama item
- tombol aksi per baris minimal memuat `Edit` dan `Hapus`

### C. Jadwal

Tab `Jadwal` tetap mempertahankan pola tampilan daftar seperti baseline sekarang, tetapi struktur datanya harus mengikuti form bisnis yang benar.

Kolom `Aksi` pada daftar `Jadwal` diharapkan berisi:

- `Edit`
- `Hapus`

Form `Tambah Jadwal` yang sudah berhasil dikonfirmasi saat ini:

- `Gelombang`
- `Tanggal Mulai`
- `Tanggal Selesai`
- `Tipe Kuota Penerimaan`
- `Kuota Penerimaan`
- `Biaya untuk semua jurusan?`
- `Jenis Tagihan`
- `Posisi Status Pembayaran`
- `Biaya Pendaftaran`
- `Harga Coret`
- `Min. Pembayaran`
- `Keterangan`

Aturan konsep `Jadwal` yang sudah dikunci:

#### Gelombang

Contoh nilai:

- `Pendaftaran Gelombang 1`

#### Tipe Kuota Penerimaan

Pilihan yang sudah diketahui:

- `Global`
- `Per Jalur Penerimaan`

Maknanya:

- `Global` berarti satu kuota berlaku untuk semua jalur
- `Per Jalur Penerimaan` berarti kuota dipisah untuk tiap jalur penerimaan

Implikasinya:

- jika `Global`, cukup satu field kuota
- jika `Per Jalur Penerimaan`, sistem harus menampilkan input kuota per jalur yang tersedia di instansi tersebut

#### Biaya untuk Semua Jurusan

Field ini bersifat boolean:

- `ya`
- `tidak`

Maknanya:

- jika `ya`, cukup ada satu nominal biaya umum
- jika `tidak`, admin harus mengisi harga untuk setiap `jurusan` yang ada di database

Implikasinya:

- daftar jurusan tidak diinput bebas
- daftar jurusan harus diambil dari data yang sudah ada di database sesuai instansi
- biaya per jurusan kemungkinan perlu struktur detail tersendiri saat implementasi

#### Jenis Tagihan

`Jenis Tagihan` dianggap sebagai referensi ke data master, bukan teks bebas.

Contoh isi master yang sudah disebut:

- `Uang Buku`
- `Uang Baju`
- `Uang Pendaftaran`

Catatan konsep:

- fungsi utama `Jenis Tagihan` saat ini terkait pengelompokan tagihan pembayaran, termasuk kebutuhan cicilan setelah daftar ulang
- struktur master finalnya masih bisa disesuaikan saat pembahasan keuangan dan daftar ulang

#### Posisi Status Pembayaran

Field ini menentukan kapan pembayaran dilakukan dalam alur PPDB.

Nilai yang sudah disebut dan aman dipakai sebagai baseline sementara:

- `Setelah Pendaftaran`

Status saat ini:

- daftar opsi final belum dikunci
- untuk dokumentasi awal, field ini tetap dipertahankan sebagai selectable field
- default sementara yang paling aman adalah `Setelah Pendaftaran`

#### Biaya dan Keterangan

Field biaya yang sudah dikonfirmasi:

- `Biaya Pendaftaran`
- `Harga Coret`
- `Min. Pembayaran`
- `Keterangan`

Aturan catatan yang sudah disebut:

- isi `0` bila biaya pendaftaran gratis

### D. Formulir Standar

Tab `Formulir Standar` untuk sementara diperlakukan sebagai `konfigurasi field bawaan` yang isinya tetap mengikuti struktur yang sekarang sudah ada.

Status konsep saat ini:

- isi field standar tetap seperti baseline sekarang
- belum ada keputusan baru untuk mengganti struktur isinya
- kegunaan yang paling masuk akal saat ini adalah untuk `form pendaftaran PPDB`
- karena flow pendaftaran publik dan `Data Pendaftar` belum dikunci penuh, posisi ini masih dianggap `arah sementara`, bukan keputusan final yang tidak bisa berubah

Rule sementara yang dipakai:

- `Formulir Standar` bukan tempat menambah field bebas baru
- `Formulir Standar` dipakai untuk mengatur field-field baku yang dianggap umum untuk proses pendaftaran
- field di tab ini sebaiknya terkait langsung dengan kebutuhan input pendaftar PPDB
- field tambahan di luar struktur baku seharusnya masuk ke `Formulir Kustom`, bukan ke `Formulir Standar`

Konfigurasi yang saat ini sudah terlihat dari baseline dan aman dipertahankan dulu:

- status `ditampilkan`
- status `wajib`
- pengelompokan field per section
- konteks `jalur penerimaan` sebagai informasi relasi field

Section yang saat ini sudah ada dan boleh dipakai dulu sebagai baseline dokumentasi:

- `Formulir Data Pendidikan`
- `Data Diri Calon Siswa`
- `Formulir Data Kesehatan`
- `Formulir Data Orang Tua`
- `Formulir Data Dokumen/File`

Kesimpulan sementara:

- `Formulir Standar` diarahkan ke `pendaftaran PPDB`
- isi awalnya tetap mengikuti daftar field yang sekarang sudah ada
- evaluasi ulang baru dilakukan saat flow `Data Pendaftar`, publik submit, dan konversi pendaftar mulai dibahas

### E. Formulir Kustom

Tab `Formulir Kustom` diperlakukan sebagai `tambahan untuk formulir bawaan` yang nanti ditampilkan di PPDB.

Maknanya:

- `Formulir Kustom` bukan pengganti `Formulir Standar`
- `Formulir Kustom` menambah field di luar field baku
- hasil akhirnya tetap menjadi bagian dari form PPDB yang dilihat dan diisi pendaftar

Rule konsep yang dikunci saat ini:

- field bawaan tetap dikelola di `Formulir Standar`
- field tambahan dikelola di `Formulir Kustom`
- `Formulir Kustom` hanya dipakai jika kebutuhan instansi tidak cukup ditangani oleh field bawaan
- field kustom yang aktif harus ikut tampil di form PPDB bersama field standar

Implikasi konsep:

- susunan form pendaftaran PPDB nantinya adalah gabungan dari:
  - field standar, dan
  - field kustom yang diaktifkan
- pemisahan ini penting agar field umum tidak tercampur dengan kebutuhan khusus per instansi
- karena sifatnya per instansi, tiap sekolah bisa memiliki tambahan field yang berbeda

Status saat ini:

- field kustom aktif sudah ikut tampil di form publik
- jenis input kustom sekarang mencakup `Teks`, `Paragraf`, `Angka`, `Uang`, `Tanggal`, `File`, dan `Pilihan`
- jenis input `Uang` diformat sebagai Rupiah di UI publik tetapi tetap disimpan sebagai angka di database
- detail validasi final lintas semua jenis input masih bisa diperkaya jika kebutuhan form makin kompleks

### F. Program Khusus

Tab `Program Khusus` untuk sementara tetap mengikuti struktur yang sekarang sudah ada.

Baseline yang saat ini dipertahankan:

- `Jalur Penerimaan`
- `Sistem Pendidikan`

Status konsep saat ini:

- bentuk dasarnya tetap sama seperti baseline sekarang
- letak final pemakaiannya belum dikunci
- kegunaan finalnya juga belum dikunci

Karena itu, untuk sementara `Program Khusus` diperlakukan sebagai area konfigurasi referensi per instansi yang belum ditetapkan sepenuhnya akan dipakai di bagian mana.

Rule sementara yang dipakai:

- struktur yang sekarang tidak perlu diubah dulu di level konsep
- `Program Khusus` belum boleh dianggap final sebagai field publik, field admin, atau filter operasional tertentu
- pemakaian nyatanya masih bisa diarahkan nanti ke:
  - form PPDB
  - jadwal
  - data pendaftar
  - pembayaran
  - atau hanya sebagai master referensi internal

Kesimpulan sementara:

- `Program Khusus` tetap dipertahankan
- isi utamanya tetap seperti sekarang
- fungsi dan posisi finalnya masih `TBD`

### G. Persyaratan

Tab `Persyaratan` tidak lagi diposisikan sebagai `deskripsi` dan `poster` yang terpisah.

Konsep yang dipilih sekarang:

- `Persyaratan` diperlakukan sebagai satu form konten khusus
- polanya lebih dekat ke `menulis artikel`
- kontennya harus fleksibel dan bisa disusun berurutan sesuai kebutuhan

Artinya admin nanti bisa menyusun isi seperti:

- teks pendek
- teks lagi
- gambar
- teks lanjutan
- gambar lagi bila diperlukan

Dengan kata lain, `Persyaratan` diarahkan ke model `konten kustom berbasis blok`, bukan satu poster tunggal.

Rule konsep yang dikunci saat ini:

- konten `Persyaratan` harus bisa memuat kombinasi teks dan gambar
- blok teks memakai rich text editor ringan, bukan textarea polos
- rich text yang diizinkan hanya format konten dasar seperti paragraf, heading, list, link aman, blockquote, dan tabel sederhana
- urutan konten harus bisa disusun sesuai kebutuhan isi
- tujuan utamanya adalah agar informasi syarat pendaftaran lebih fleksibel dan tidak terkunci dalam satu gambar poster
- pendekatan `deskripsi terpisah + poster terpisah` tidak lagi menjadi arah utama
- konten HTML wajib disanitasi sebelum disimpan dan sebelum ditampilkan pada website publik

Implikasi konsep:

- isi `Persyaratan` nantinya lebih cocok diperlakukan sebagai konten artikel atau block editor sederhana
- format ini lebih aman untuk kebutuhan yang berubah-ubah per instansi
- konten yang dihasilkan tetap ditampilkan di website PPDB

Status saat ini:

- implementasi aktif memakai block builder sederhana dengan blok `teks rich text` dan `gambar`
- tag/atribut berisiko seperti `script`, `style`, `iframe`, `onclick`, dan link `javascript:` dibuang oleh sanitizer
- arah kontennya tetap `satu form fleksibel` untuk menyusun teks dan gambar secara berurutan

### H. Informasi

Tab `Informasi` mengikuti arah yang sama seperti `Persyaratan`.

Artinya:

- `Informasi` tidak diposisikan sebagai `deskripsi` dan `poster` yang terpisah
- `Informasi` diperlakukan sebagai satu form konten fleksibel
- pola isinya juga lebih dekat ke `menulis artikel`

Konten `Informasi` harus bisa disusun campuran, misalnya:

- teks
- gambar
- teks lagi
- gambar lagi

Rule konsep yang dikunci saat ini:

- `Informasi` memakai pendekatan konten fleksibel berbasis urutan blok
- konten harus bisa memuat kombinasi teks dan gambar
- blok teks memakai rich text editor ringan dengan batas HTML yang sama seperti `Persyaratan`
- urutan isi harus bisa disusun sesuai kebutuhan instansi
- pendekatan poster tunggal tidak lagi menjadi arah utama
- konten HTML wajib disanitasi sebelum disimpan dan sebelum ditampilkan pada website publik

Implikasi konsep:

- `Informasi` lebih cocok diperlakukan sebagai konten artikel atau editor blok sederhana
- pola ini memudahkan instansi menyusun konten seperti pengumuman gelombang, kontak, CTA, QR, atau informasi tambahan lain tanpa harus merangkum semuanya ke satu gambar
- konten yang dihasilkan tetap ditampilkan di website PPDB

Kesimpulan sementara:

- `Informasi` dan `Persyaratan` sekarang punya arah konsep yang sama
- keduanya menjadi area konten fleksibel
- beda keduanya nanti lebih pada isi dan tujuan komunikasinya, bukan bentuk editornya
- implementasi aktif sudah memakai editor rich text ringan untuk blok teks dan render publik yang distyling lewat `.ppdb-rich-content`

### I. Daftar Ulang

Tab `Daftar Ulang` diperlakukan sebagai konfigurasi tagihan daftar ulang per instansi.

Sumber datanya tidak diinput bebas seluruhnya, tetapi mengambil referensi dari master yang sudah ada.

Field konsep yang sudah dikunci saat ini:

- `Nama Jurusan`
- `Jenis Tagihan`
- `Jumlah Tagihan`
- `Catatan`

Rule konsep yang dikunci:

- `Nama Jurusan` mengambil dari master `Jurusan`
- `Jenis Tagihan` mengambil dari master `Jenis Tagihan`
- `Jumlah Tagihan` diisi sebagai nominal tagihan
- `Catatan` diisi manual bila diperlukan

Implikasi konsep:

- `Daftar Ulang` tidak memakai input teks bebas untuk `jurusan`
- `Daftar Ulang` tidak memakai input teks bebas untuk `jenis tagihan`
- hubungan ke master penting agar data daftar ulang konsisten dengan area PPDB dan keuangan
- satu instansi bisa memiliki beberapa baris tagihan daftar ulang sesuai kebutuhan jurusan dan jenis tagihannya

Kesimpulan sementara:

- `Daftar Ulang` adalah daftar komponen tagihan
- komponennya berasal dari master `Jurusan` dan `Jenis Tagihan`
- field bebas yang tersisa saat ini hanya nominal dan catatan
- implementasi aktif saat ini menampilkan ringkasan operasional daftar ulang di status publik dan detail admin pendaftar
- ringkasan daftar ulang membaca komponen biaya dari konfigurasi ini dan kelengkapan data wajib dari snapshot form pendaftaran
- pembayaran daftar ulang belum menjadi ledger/payment gateway terpisah; ledger aktif tetap fokus pada biaya pendaftaran PPDB

### J. Status Kustom

Tab `Status Kustom` untuk sementara tetap mengikuti perilaku yang sekarang sudah ada.

Konsep yang sudah dikunci saat ini:

- admin bisa menambah status baru
- admin bisa menentukan status baru itu berada di nomor urut berapa
- ketika status baru dimasukkan ke urutan tertentu, status-status yang sudah ada harus menyesuaikan

Maknanya:

- `Status Kustom` tetap punya urutan
- urutan tidak statis
- perubahan posisi satu status bisa menggeser status lain yang berada di bawah atau di sesudahnya

Rule konsep yang saat ini aman dipakai:

- status dibuat per instansi
- status bisa ditambahkan sesuai kebutuhan instansi
- pengelolaan urutan adalah bagian inti dari fitur ini
- perilaku penyesuaian urutan harus otomatis, bukan dikelola manual satu per satu

Status konsep saat ini:

- kegunaan final `Status Kustom` belum dikunci sebagai workflow PPDB aktif
- alur pendaftaran dan opsi status pendaftar saat ini memakai `Beranda > Alur Pendaftaran`
- untuk sementara, yang dianggap pasti dari `Status Kustom` baru perilaku pengelolaannya, bukan tujuan operasional akhirnya

Kemungkinan arah pemakaian di masa berikutnya masih terbuka, misalnya:

- status proses pendaftar
- status pembayaran
- status daftar ulang
- label tracking internal admin

Kesimpulan sementara:

- struktur dan perilaku `Status Kustom` sudah cukup jelas
- kegunaan akhirnya masih `TBD`
- baseline sekarang boleh dipertahankan sampai fungsi nyatanya benar-benar dikunci

### K. Analitik

Tab `Analitik` untuk sementara disamakan saja dengan baseline yang ada sekarang.

Artinya:

- tidak ada perubahan arah konsep dulu
- struktur dan tampilan saat ini boleh dipakai sebagai pegangan sementara
- evaluasi lebih detail bisa dilakukan nanti jika kebutuhan pelaporan PPDB sudah lebih jelas

Kesimpulan sementara:

- `Analitik` tetap seperti sekarang
- belum ada kebutuhan perubahan konsep tambahan pada fase dokumentasi ini

### L. Data Pendaftar

Tab `Data Pendaftar` diperlakukan sebagai area tampilan data yang sudah diinput oleh pendaftar.

Maknanya:

- `Data Pendaftar` bukan tempat menyusun form
- `Data Pendaftar` bukan tempat menentukan field pendaftaran
- `Data Pendaftar` hanya menampilkan hasil data yang sudah masuk

Sumber datanya berasal dari `form pendaftaran PPDB`.

Rule konsep yang dikunci saat ini:

- form pendaftaran harus mengikuti setting PPDB yang sudah dikonfigurasi sebelumnya
- karena instansi ada lebih dari satu, form pendaftaran bisa berbeda antar instansi
- perbedaan form antar instansi bergantung pada setting instansi tersebut
- `Data Pendaftar` hanya menampilkan hasil submit dari form sesuai instansi terkait

> Update implementasi 2026-04-26: form pendaftaran publik fase awal sekarang berjalan sebagai wizard per section. Langkah pertama memilih pengisi form, lalu mode `Orang tua atau wali` mengisi data pengisi sebelum lanjut ke data calon siswa. Field inti bawaan sistem dan field standar `form-data-diri` digabung sebagai satu step publik `Data Diri Calon Siswa`, termasuk field kustom yang kategorinya cocok. Dropdown wilayah pengisi memakai open API wilayah Indonesia di browser dan tetap memiliki fallback alamat wajib bila API tidak tersedia. Form publik juga memiliki step `Pembayaran` untuk memilih metode awal sebelum submit. Pendaftar dapat mengecek posisi alur melalui halaman status publik berbasis nomor pendaftaran.

Implikasi konsep:

- tidak ada satu form pendaftaran tunggal yang dipakai sama untuk semua instansi
- `SD A`, `SMP A`, dan `SMA A` bisa memiliki form pendaftaran berbeda
- konfigurasi seperti `Formulir Standar`, `Formulir Kustom`, dan setting terkait instansi akan mempengaruhi bentuk data yang masuk
- tampilan `Data Pendaftar` pada akhirnya harus membaca data berdasarkan instansi dan struktur form yang berlaku pada saat pendaftaran

Kesimpulan sementara:

- `Data Pendaftar` adalah hasil tampilan data submit
- bentuk data yang tampil bergantung pada form pendaftaran per instansi
- sumber kebenaran form tetap berada di setting PPDB, bukan di halaman `Data Pendaftar`

### M. Pembayaran PPDB

Modul `Pembayaran PPDB` diperlakukan sebagai area operasional tagihan pendaftar, bukan tempat mengatur nominal biaya.

> Update implementasi 2026-04-26: fase awal `Pembayaran PPDB` sudah aktif sebagai ledger pembayaran manual. Nominal dan komposisi biaya berasal dari snapshot `Jadwal`, pembayaran dicatat per transaksi pada `ppdb_registration_payments`, void tidak menghapus histori, dan setiap pembayaran/void tersinkron ke jurnal Finance. Submit publik juga membentuk nomor invoice, token akses invoice, dan metode pembayaran pilihan pendaftar.

Keputusan arah yang dipakai saat ini:

- fase awal pembayaran hanya menangani `biaya pendaftaran`
- sumber nominal biaya pendaftaran berasal dari `Jadwal`
- `Daftar Ulang` tetap menjadi konfigurasi tagihan lanjutan dan ringkasan operasional, tetapi belum diaktifkan sebagai workflow pembayaran utama pada fase awal

Maknanya:

- `Pengaturan Web` tetap menjadi source of truth konfigurasi biaya
- `Pembayaran PPDB` hanya membaca dan memproses tagihan yang sudah terbentuk dari konfigurasi tersebut
- `Data Pendaftar` menampilkan nomor pendaftaran, status bayar, total/sisa tagihan, dan komposisi biaya sebagai data baca sebelum panitia mencatat pembayaran
- status publik pendaftar menampilkan ringkasan daftar ulang ketika pengaturan memuat tahap atau komponen daftar ulang, tanpa membuka akses token invoice
- `payment_snapshot.components` menjadi struktur awal line item biaya untuk kebutuhan tampilan admin dan integrasi kanal pembayaran berikutnya
- halaman invoice publik menjadi tempat pendaftar melihat invoice, nomor pendaftaran, komposisi tagihan, total/minimum pembayaran, dan metode pembayaran yang dipilih
- pendaftar boleh mengganti metode pembayaran dari halaman invoice selama belum ada pembayaran tercatat
- halaman status publik menjadi tempat pendaftar memantau alur pendaftaran dengan nomor pendaftaran

#### Metode Pembayaran Publik

Untuk fase awal, metode pembayaran yang tampil ke pendaftar dibatasi pada kanal yang sudah siap dipakai:

- `Tunai`
- `QRIS`

Opsi berikut disiapkan untuk admin dan perluasan integrasi berikutnya, tetapi belum ditampilkan sebagai pilihan publik fase awal:

- `Transfer Bank`
- `Virtual Account`

Catatan:

- pilihan pendaftar disimpan sebagai `preferred_payment_method`
- saat panitia mencatat pembayaran manual, metode pilihan pendaftar dipakai sebagai default agar input admin lebih konsisten
- penambahan payment gateway nanti sebaiknya menambah provider/channel tanpa menghapus histori invoice dan ledger yang sudah ada

#### Invoice Publik

Setelah pendaftaran dikirim, sistem membuat:

- `registration_number`
- `invoice_number`
- `invoice_access_token`
- `preferred_payment_method`

Aturan invoice publik:

- pendaftar diarahkan ke halaman invoice setelah submit berhasil
- halaman invoice wajib memakai token akses `key`
- invoice tanpa token, token kosong, token salah, atau instansi tidak cocok harus mengembalikan 404
- nomor invoice tidak boleh menjadi satu-satunya kunci akses publik
- token akses invoice dipakai sebagai pengaman fase awal sampai ada akun pendaftar atau portal pembayaran yang lebih lengkap
- metode pembayaran hanya bisa diganti selama belum ada pembayaran tercatat dan status belum `Lunas`/`Gratis`

#### Cek Status Publik

Halaman status publik membaca data berdasarkan nomor pendaftaran.

Data yang ditampilkan:

- nomor pendaftaran
- nomor invoice
- status pembayaran
- ringkasan tagihan
- tahap pendaftaran saat ini
- timeline dari tahapan aktif `Pengaturan Web > Beranda > Alur Pendaftaran`

Aturan keamanan:

- halaman status publik boleh memakai nomor pendaftaran sebagai input
- halaman status publik tidak boleh mengekspos `invoice_access_token`
- link invoice bertoken tetap menjadi jalur untuk detail invoice dan perubahan metode pembayaran

Tahap pendaftaran:

- opsi status admin diambil dari tahapan aktif `Beranda`
- tahapan seperti `Ujian Tulis`, `Wawancara`, `Pengumuman`, atau tahap lain dibuat di Beranda, diurutkan dari sana, lalu tampil di status publik
- status akhir sistem seperti `Diterima`, `Ditolak`, dan `Mundur` tetap tersedia untuk keputusan akhir dan konversi siswa

Catatan keamanan implementasi 2026-04-26:

- akses publik PPDB ditutup untuk instansi nonaktif
- submit pendaftaran publik dibatasi rate limiter per IP + instansi
- form publik memakai honeypot sederhana untuk mengurangi spam bot
- upload dokumen publik dibatasi ke ekstensi aman `pdf`, `jpg`, `jpeg`, `png`, dan `webp`
- mutasi pendaftar/pembayaran/konversi dicatat di audit log
- akses invoice publik memakai token acak dan scoped ke instansi
- halaman status publik tidak mengekspos token invoice
- perubahan metode pembayaran publik dicatat di audit log

#### Arah Fase Implementasi

##### Fase 1

Fase pertama yang paling aman:

- fokus pada `biaya pendaftaran`
- verifikasi pembayaran masih `manual`
- belum mengunci integrasi payment gateway
- belum mengunci approval multi-level atau rekonsiliasi bank
- belum mengunci workflow cicilan daftar ulang

##### Fase 2

Setelah flow pendaftar dan status diterima lebih jelas:

- `Daftar Ulang` bisa masuk ke workflow pembayaran
- kebutuhan cicilan atau multi-tagihan bisa diperluas
- integrasi kanal pembayaran bisa dibahas terpisah

#### Sumber Data Tagihan Fase 1

Tagihan fase awal dibentuk dari kombinasi:

- `Instansi`
- `Pendaftar`
- `Jadwal`
- `Jenis Tagihan`
- aturan biaya pada `Jadwal`

Aturan pengambilan nominal yang paling aman saat ini:

- jika `Biaya untuk semua jurusan = ya`, ambil nominal umum dari `Jadwal`
- jika `Biaya untuk semua jurusan = tidak`, ambil nominal berdasarkan `jurusan` pendaftar
- `Min. Pembayaran` tetap dibaca dari `Jadwal`
- `Posisi Status Pembayaran` tetap disimpan sebagai konteks aturan, walaupun daftar status finalnya belum dikunci

#### Cakupan Data yang Ditampilkan

Untuk fase awal, modul `Pembayaran PPDB` idealnya menampilkan data seperti:

- instansi
- nomor pendaftaran
- nama pendaftar
- gelombang atau jadwal
- jenis tagihan
- total tagihan
- minimum pembayaran
- total dibayar
- sisa tagihan
- status pembayaran

Field ini masih dapat disesuaikan saat implementasi tabel final dibahas, tetapi arah fungsinya sudah cukup jelas.

#### Status Pembayaran Fase 1

Untuk menghindari kompleksitas terlalu dini, status pembayaran fase awal sebaiknya sederhana:

- `Belum Bayar`
- `Sebagian`
- `Lunas`
- `Gratis`

Maknanya:

- `Belum Bayar` = belum ada pembayaran yang diterima
- `Sebagian` = pembayaran masuk tetapi belum memenuhi total tagihan
- `Lunas` = total tagihan sudah terpenuhi
- `Gratis` = jadwal/biaya pendaftaran bernilai 0

Status ini sengaja tidak terlalu banyak supaya mudah dipakai pada fase awal.

#### Cara Proses Fase 1

Flow operasional yang paling aman untuk fase awal:

1. pendaftar submit form PPDB
2. pendaftar memilih metode pembayaran awal pada step `Pembayaran`
3. sistem membentuk record pendaftar, nomor pendaftaran, nomor invoice, token invoice, dan snapshot tagihan
4. pendaftar melihat invoice publik melalui URL bertoken
5. pendaftar dapat mengganti metode pembayaran selama belum ada pembayaran tercatat
6. pendaftar dapat mengecek status pendaftaran dengan nomor pendaftaran
7. admin melihat tagihan di modul `Pembayaran PPDB`
8. admin mencatat pembayaran manual per transaksi
9. sistem menghitung ulang total dibayar, sisa tagihan, dan status pembayaran dari ledger aktif
10. admin memindahkan pendaftar ke tahap aktif dari Beranda, misalnya ujian atau wawancara
11. jika ada salah input, admin melakukan void dengan alasan sehingga histori tetap terbaca

Catatan:

- detail bukti transfer, upload bukti bayar, atau integrasi kanal otomatis belum dikunci di dokumen ini
- jika nanti dibutuhkan, area itu dibahas sebagai ekstensi fase berikutnya
- void pembayaran sudah aktif untuk koreksi salah input, tetapi bukan pengganti approval atau rekonsiliasi bank final

#### Relasi ke Daftar Ulang

Walaupun `Daftar Ulang` sudah menyimpan komponen tagihan, saat ini pendekatan yang paling rapi adalah:

- `Daftar Ulang` tetap diperlakukan sebagai konfigurasi biaya lanjutan
- halaman status publik dan detail `Data Pendaftar` menampilkan ringkasan biaya/data daftar ulang agar panitia dan pendaftar tahu komposisinya
- modul `Pembayaran PPDB` fase awal belum wajib memproses tagihan daftar ulang sebagai ledger terpisah
- aktivasi pembayaran daftar ulang menunggu kejelasan flow:
  - pendaftar diterima
  - kapan daftar ulang dibuka
  - apakah daftar ulang dibayar sekaligus atau bertahap

Kesimpulan sementara:

- `Pembayaran PPDB` fase awal fokus ke `biaya pendaftaran`
- `Daftar Ulang` sudah masuk sebagai ringkasan operasional, tetapi belum dimasukkan ke workflow pembayaran aktif
- pendekatan ini paling aman karena sumber datanya sudah jelas dan tidak menggantung pada flow lanjutan yang belum final

---

## Dependensi Master Data yang Sudah Mulai Terlihat

Walaupun belum seluruhnya dibahas tuntas, konsep PPDB saat ini sudah menunjukkan kebutuhan master data berikut:

- `Instansi`
- `Jalur Penerimaan`
- `Jenis Tagihan`
- `Jurusan`

Status saat ini:

- `Instansi` sudah jelas dipakai sebagai konteks utama
- `Jalur Penerimaan` sudah diperlukan untuk mode kuota per jalur
- `Jenis Tagihan` sudah diperlukan untuk jadwal dan potensi relasi ke pembayaran/daftar ulang
- `Jurusan` sudah diperlukan bila biaya tidak global

Dokumen ini belum mengunci bentuk tabel final untuk master-master tersebut.

---

## Posisi Implementasi yang Sudah Ada di Code

Per `2026-04-26`, area `Pengaturan Web` PPDB yang ada di code sudah diselaraskan ke keputusan konsep pada dokumen ini untuk:

- submenu admin PPDB
- halaman `Pengaturan Web`
- preview halaman publik PPDB
- penyimpanan settings per instansi
- analytics kunjungan landing page
- form pendaftaran publik per instansi
- wizard form pendaftaran publik dengan mode pengisi calon siswa/orang tua
- blok rich text tersanitasi pada tab `Persyaratan` dan `Informasi`
- halaman admin `Data Pendaftar`

Catatan:

- penyelarasan ini terutama berlaku untuk area `Pengaturan Web`
- area di luar `Pengaturan Web` belum otomatis dianggap final secara produk
- implementasi berikutnya untuk `Pembayaran PPDB` dan flow operasional lanjutan tetap harus mengikuti dokumentasi yang belum selesai

---

## Area PPDB yang Masih Harus Dibahas

Berikut area yang masih perlu dikunci di dokumentasi sebelum implementasi lanjut:

1. `Pembayaran PPDB`
2. flow operasional setelah submit publik
3. flow seleksi dan perubahan status pendaftar
4. flow konversi pendaftar menjadi siswa aktif

---

## Urutan Bahas yang Disarankan

Supaya diskusi tidak bercampur, urutan aman untuk pembahasan berikutnya:

1. `Pembayaran PPDB`
2. flow publik dan flow operasional setelah pendaftar masuk

---

## Rule Sementara untuk Pengembangan

Sampai dokumentasi PPDB dianggap cukup matang:

- anggap `Pengaturan Web` sebagai baseline aktif yang sudah mengikuti dokumen ini
- jangan anggap area PPDB lain di luar keputusan dokumen sudah final hanya karena sudah ada di code
- jangan mengunci schema final PPDB tanpa keputusan dokumentasi yang memadai
- jangan mencampur data antar tab hanya demi mengejar tampilan cepat
- semua konfigurasi tetap harus mengikuti konteks instansi yang dipilih
- semua aksi admin PPDB harus tetap berada di bawah permission backend
