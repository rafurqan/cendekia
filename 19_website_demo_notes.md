# 19 — Website Demo Notes

> **Fungsi:** Rangkuman awal hasil demo untuk konteks website/back office
> **Status:** Draft
> **Last Updated:** 2026-04-22

---

## Tujuan Dokumen

Dokumen ini dipakai sebagai catatan kerja awal dari sesi demo, khusus untuk konteks `website` terlebih dahulu.

Dokumen ini belum dianggap sebagai PRD final dan belum otomatis menjadi keputusan implementasi penuh. Bagian yang belum jelas tetap ditandai sebagai `TBD`.

---

## Ringkasan Demo

Berdasarkan rangkuman yang diberikan, produk yang sedang dibahas adalah:

- aplikasi sekolah sistem
- aplikasi back office untuk operasional internal sekolah
- berbasis web
- dipakai oleh pihak internal lembaga, bukan publik umum

Ruang lingkup besar yang disebut dalam demo mencakup:

- PPDB
- presensi
- pembayaran
- LMS
- CBT

Semua area tersebut diarahkan untuk masuk ke aplikasi yang sama, tetapi implementasinya tetap bertahap.

---

## Posisi Produk

Saat ini aplikasi diposisikan sebagai `back office internal sekolah/lembaga`.

Pengguna yang disebut dalam demo antara lain:

- operator
- bendahara
- yayasan
- pihak internal sekolah lainnya

Implikasinya:

- halaman ini bukan portal publik utama
- aksesnya ditujukan untuk pengguna internal yang memiliki akun dan hak akses
- tampilan, navigasi, dan permission harus mengikuti kebutuhan operasional internal

---

## Baseline Website yang Sudah Pasti dari Demo

Hal-hal berikut sudah cukup jelas dari demo dan aman dijadikan acuan awal:

### 1. Platform

- aplikasi berbasis web
- dipakai sebagai pusat kerja internal sekolah

### 2. Sifat Akses

- akses utama untuk internal lembaga
- bukan halaman yang bebas diakses publik

### 3. Identitas Awal

Pada tampilan awal, sistem akan menampilkan:

- nama yayasan, atau
- nama sekolah

Artinya identitas lembaga harus terlihat sejak awal saat pengguna masuk ke aplikasi.

### 4. Arah Modul

Sistem dipersiapkan sebagai satu aplikasi yang menaungi beberapa area kerja:

- PPDB
- presensi
- pembayaran
- LMS
- CBT

---

## Hal yang Belum Dikunci

Bagian berikut belum cukup jelas dari rangkuman demo dan belum boleh dianggap final:

- apakah identitas utama yang ditampilkan selalu `nama yayasan`, atau bisa `nama sekolah` per instansi
- apakah satu yayasan mengelola banyak instansi dalam satu dashboard yang sama
- apakah landing awal setelah login berupa dashboard ringkas, pemilih instansi, atau halaman overview yayasan
- apakah PPDB publik dan back office PPDB dipisah total atau tetap terhubung dari satu domain aplikasi
- prioritas implementasi modul setelah PPDB

---

## Implikasi ke Implementasi

Kalau mengacu pada rangkuman demo ini, maka baseline implementasi website sebaiknya menjaga arah berikut:

- fokus utama tetap pada kebutuhan internal sekolah
- permission menjadi fondasi utama untuk semua menu dan aksi
- identitas lembaga harus jelas di tampilan awal
- modul dikembangkan bertahap, tetapi tetap berada dalam satu ekosistem aplikasi

---

## Catatan Kerja Lanjutan

Dokumen ini baru berfungsi sebagai `catatan sumber` dari demo.

Saat implementasi mulai dikerjakan, perlu diturunkan lagi menjadi dokumen yang lebih spesifik, misalnya:

- struktur website/back office awal
- perilaku dashboard awal
- model multi-instansi atau per sekolah
- batas antara area internal dan area publik
- prioritas modul fase implementasi

---

## Sumber Rangkuman

Berikut isi rangkuman yang menjadi dasar dokumen ini:

> Ini adalah aplikasi sekolah sistem atau aplikasi back office yang nantinya akan digunakan oleh lembaga khususnya internal sekolah dalam hal pengelolaan segala macam bentuk administrasi sekolah pendidikan, baik itu mulai dari starting PPDB, presensi, pembayaran, sampai dengan nanti fitur LMS dan juga CBT itu nanti akan masuk di aplikasi yang sama. Dan ini adalah tampilan di awal, jadi ini nanti adalah yang mengakses lembaga atau internal saja sekolah, mungkin operator, mungkin bagian bendahara, mungkin bagian yayasan itu nanti yang bisa mengakses halaman ini. Dan ini adalah aplikasi berbasis web khusus untuk sekolah sistem di sini, di mana untuk tampilan pertama akan menampilkan nama yayasan ataupun nama sekolah.
