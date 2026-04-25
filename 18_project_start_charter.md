# 18 — Project Start Charter

> **Project:** Cendekia
> **Focus:** Mengunci cara memulai project agar rapi, konsisten, dan tidak berubah-ubah
> **Based On:** prinsip practical engineering dari roadmap AI engineering yang disesuaikan untuk Laravel + Blade + Livewire
> **Last Updated:** 2026-04-21

---

## Tujuan

Dokumen ini mengubah prinsip artikel tadi menjadi aturan kerja yang relevan untuk `Cendekia`.

Artikel aslinya banyak membahas:
- Python
- FastAPI
- LLM apps
- RAG
- agents

Bagian itu **tidak diambil mentah-mentah** untuk project ini.

Yang diambil adalah prinsip intinya:
- foundation first
- build real product, not tutorial glue
- lock decisions early
- quality gates from the start
- deployment and reliability are part of the project, not afterthoughts

---

## Apa yang Relevan dari Artikel

Untuk project `Laravel + Blade + Livewire`, bagian artikel yang paling relevan adalah:

1. Kuasai fondasi software engineering sebelum fitur bertambah banyak.
2. Semua project harus bisa dijalankan, dites, dan dipahami orang lain.
3. Jangan pindah-pindah arsitektur saat implementasi sudah berjalan.
4. Reliability, logging, queue, cache, dan deployment harus dipikirkan sejak awal.
5. Setiap milestone harus terdokumentasi dan tervalidasi.

---

## Apa yang Belum Sesuai di Project Saat Ini

Berdasarkan kondisi repo saat ini, hal-hal berikut masih belum fully aligned dengan prinsip di atas:

### 1. Source of truth project belum sepenuhnya terkunci
- Sebagian dokumen lama masih menyebut Laravel 11.
- App yang benar-benar terinstall sekarang adalah Laravel 13.
- `ARCHITECTURE_OVERVIEW.md` masih sangat bercampur antara target besar jangka panjang dan kondisi implementasi saat ini.

### 2. Runtime lokal belum final
- `.env.example` sudah diarahkan ke PostgreSQL + Redis + Mailpit.
- Tetapi `.env` aktif masih belum dipindahkan penuh ke target lokal final.
- Database kerja aktual masih belum difinalkan ke PostgreSQL.

### 3. Repo masih terasa seperti skeleton yang baru di-bootstrap
- `README.md` sebelumnya masih README default Laravel.
- `composer.json` masih memakai name/description bawaan skeleton.
- Belum ada project charter yang secara eksplisit mengunci arah awal project.

### 4. Workflow engineering belum lengkap
- Belum ada git repository aktif di root project.
- Belum ada CI (`.github/workflows/...`).
- Belum ada `docker-compose.yml`.
- Belum ada static analysis seperti Larastan/PHPStan.

### 5. Production-minded baseline belum lengkap
- audit log belum dibangun
- observability/logging policy belum dikunci
- deployment strategy belum ditulis
- queue worker standard belum difinalkan
- cache invalidation rules belum tertulis

---

## Keputusan yang Dikunci

Mulai dari dokumen ini, keputusan awal berikut dianggap terkunci sampai ada alasan yang jelas untuk mengubahnya:

### Stack utama
- PHP 8.4+
- Laravel 13
- Blade
- Livewire 3 + Volt
- TailwindCSS
- PostgreSQL
- Redis
- Mailpit untuk local email sink
- Spatie Laravel Permission

### Auth strategy
- Web admin memakai session-based auth
- Breeze Livewire dipakai sebagai baseline auth awal
- API/mobile auth dengan Sanctum adalah fase berikutnya, bukan fokus foundation saat ini

### UI strategy
- light theme default
- calm, friendly, professional admin UI
- Blade components untuk UI reusable
- Livewire untuk interaction-heavy admin pages

### Data strategy
- `users` memakai UUID
- soft delete untuk user-level entity
- status user terpusat
- role/permission menggunakan Spatie

### Quality strategy
- formatting: `Pint`
- tests: `PHPUnit`
- docs progress dan testing harus diperbarui saat milestone berubah

---

## Prioritas Sebelum Memulai Feature Modules

Sebelum mengerjakan modul seperti akademik, keuangan, kartu, atau kesiswaan, project harus menyelesaikan fondasi berikut:

1. finalisasi environment lokal
2. finalisasi auth + user + role + permission
3. finalisasi design system admin dasar
4. audit log baseline
5. queue + cache + mail baseline
6. CI dan onboarding minimum

Jika ini belum selesai, modul fitur berisiko membuat codebase cepat berubah arah.

---

## Urutan Kerja yang Harus Diikuti

### Phase A — Lock the Ground
- finalkan `.env`
- finalkan PostgreSQL
- finalkan Redis
- finalkan Mailpit
- inisialisasi git
- rapikan README, scripts, dan workflow dasar

### Phase B — Secure the Core
- login/logout
- password reset
- user status enforcement
- role & permission seeding
- admin seeded account
- route protection

### Phase C — Make It Usable
- admin layout shell
- reusable components
- navigation by permission
- user management baseline

### Phase D — Make It Reliable
- audit log
- queue strategy
- cache rules
- testing expansion
- CI baseline

Baru setelah itu pilih modul fitur pertama.

---

## Rules Agar Project Tidak Berubah-Ubah

### Rule 1
Jangan mengubah keputusan stack tanpa alasan teknis yang nyata.

### Rule 2
Jangan menambah modul fitur baru sebelum fondasi akses dan user management stabil.

### Rule 3
Jangan mengubah arsitektur hanya karena melihat tutorial atau artikel lain yang terlihat lebih modern.

### Rule 4
Current codebase menang atas dokumen lama yang belum diperbarui.

### Rule 5
Skill lokal project menang atas skill external.

### Rule 6
Setiap perubahan fondasi harus mengubah:
- progress doc
- testing doc
- docs lain jika keputusan arsitektur benar-benar berubah

### Rule 7
Semua milestone harus bisa:
- dijalankan
- dites
- dijelaskan

---

## Gap Prioritas Tinggi yang Harus Ditutup Selanjutnya

Urutan gap yang paling penting sekarang:

1. aktifkan PostgreSQL/Redis/Mailpit di `.env`
2. inisialisasi git
3. buat README project yang benar
4. tambahkan CI dasar
5. tambahkan static analysis
6. bangun audit log baseline

---

## Definition of Ready untuk Mulai Modul Pertama

Project dianggap siap masuk ke modul pertama jika:

- environment lokal final sudah jalan
- migration dan seeder berjalan di PostgreSQL
- role/permission baseline bekerja
- admin login bekerja
- user inactive/suspended diblok
- formatter dan test berjalan stabil
- README dan docs dasar sudah sinkron

Jika poin ini belum selesai, jangan anggap project siap masuk modul bisnis besar.
