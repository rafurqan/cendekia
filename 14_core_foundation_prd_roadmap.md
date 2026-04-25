# 14 — Core Foundation PRD & Roadmap

> **Project:** Cendekia School Management System
> **Focus:** Bangun core system yang kuat sebelum masuk ke feature modules
> **Stack Decision:** Laravel 11 · Blade · Livewire 3 · PostgreSQL · Redis · TailwindCSS
> **Recommended Timeline:** 8-10 weeks for production-ready foundation
> **Last Updated:** 2026-04-21

---

## 🎯 Tujuan Dokumen

Dokumen ini menjadi acuan fase awal pengembangan agar pondasi sistem:
- rapi secara struktur
- scalable untuk penambahan modul
- aman dari sisi authentication dan authorization
- konsisten untuk frontend dan backend
- siap dipakai sebagai base sebelum implementasi feature besar

Fokus dokumen ini **bukan** membahas seluruh fitur detail, tetapi menetapkan:
- keputusan teknis utama
- urutan pengerjaan core
- deliverables tiap fase
- estimasi waktu realistis
- dependency antar fase

---

## 🧭 Product Goal Fase Awal

Sebelum membangun modul seperti akademik, keuangan, kartu, dan kesiswaan, sistem harus punya core yang stabil:

1. Project structure yang bersih dan konsisten
2. Authentication dan session management yang aman
3. User, role, permission, dan audit trail yang matang
4. UI foundation yang reusable
5. Database, cache, queue, dan email infrastructure yang siap pakai
6. Testing baseline, logging, dan security baseline

Jika core ini kuat, modul berikutnya akan jauh lebih cepat dibangun dan lebih mudah dirawat.

---

## 🧱 Keputusan Teknologi Inti

### Backend
- **Framework:** Laravel 11
- **UI Rendering:** Blade
- **Reactive UI:** Livewire 3
- **Database:** PostgreSQL
- **Cache & Queue:** Redis
- **Search sederhana:** PostgreSQL indexing + query optimization
- **File storage:** local/public untuk dev, S3-compatible storage untuk production-ready path

### Kenapa Redis?
- Cocok untuk cache config, permissions, settings, dan dashboard stats
- Bisa dipakai sekaligus untuk queue
- Enak untuk rate limiting, locks, dan session jika nanti dibutuhkan
- Sudah battle-tested untuk Laravel

### Rekomendasi pemakaian Redis
- `cache`: permission cache, school settings, active academic year, dashboard counters
- `queue`: email jobs, notification jobs, export jobs, heavy processing
- `rate limiter`: login throttling, OTP/request-sensitive endpoints
- `session`: opsional

**Rekomendasi:** pada fase awal web admin tetap gunakan database/session Laravel default jika ingin sederhana, lalu pindah ke Redis session jika traffic mulai naik atau multi-instance deployment sudah dipakai.

---

## 🔐 Authentication & Authorization Strategy

### Rekomendasi utama
- **Web auth:** Laravel session-based authentication
- **Starter kit:** Laravel Breeze dengan Blade/Livewire
- **API/mobile auth:** Laravel Sanctum
- **Authorization:** Spatie Laravel Permission

### Kenapa kombinasi ini?
- `Breeze` mempercepat setup login, reset password, verification, dan flow auth standar
- `Session auth` lebih natural untuk dashboard internal berbasis Blade/Livewire
- `Sanctum` cocok saat nanti API mobile mulai aktif
- `Spatie Permission` adalah standar yang stabil untuk role-permission management

### Keputusan implementasi
- Fase core **tidak perlu langsung** membangun refresh-token architecture yang kompleks jika mobile app belum aktif
- Prioritas awal:
  - login/logout web
  - forgot/reset password
  - email verification opsional
  - lockout / throttling login
  - role & permission middleware
- Setelah core stabil, baru tambahkan:
  - API auth
  - token lifecycle
  - device/session management

### Security baseline auth
- password hashing dengan bcrypt/argon2id
- throttling login
- session regeneration setelah login
- CSRF protection
- secure cookies
- inactive/suspended user blocking
- optional 2FA untuk admin di fase lanjutan

---

## 📧 Email Strategy

### Rekomendasi
- **Framework mailer:** Laravel Mail + Notifications
- **Queue:** Redis queue
- **Dev environment:** Mailpit
- **Production provider recommendation:** Postmark, Mailgun, atau AWS SES

### Kenapa begitu?
- Laravel Mail/Notification sudah native, rapi, dan mudah di-test
- Mailpit memudahkan development lokal tanpa kirim email sungguhan
- Provider seperti Postmark/Mailgun/SES lebih stabil daripada SMTP hosting biasa

### Email di fase awal
- password reset
- account invitation / akun berhasil dibuat
- notifikasi sistem penting

### Belum prioritas di fase awal
- template builder yang terlalu kompleks
- multi-channel notification penuh
- WhatsApp integration

---

## 🎨 Frontend Style Direction

### Prinsip UI
- profesional, bersih, dan mudah dipakai staf sekolah
- fokus ke readability dan kecepatan kerja
- komponen konsisten, tidak terlalu ramai
- mobile-friendly untuk halaman penting, desktop-first untuk dashboard admin

### Stack UI
- **TailwindCSS** untuk utility styling
- **Blade Components** untuk reusable UI building blocks
- **Livewire** untuk interaction-heavy admin pages

### Design system awal
- **Theme:** light theme sebagai default
- **Color direction:** slate/neutral + emerald/blue sebagai aksen utama
- **Typography:** gunakan stack yang rapi dan aman, misalnya `Instrument Sans`, `Plus Jakarta Sans`, atau font setara yang konsisten
- **Spacing:** gunakan skala 4/8/12/16 agar layout stabil
- **Components wajib:** button, input, select, textarea, modal, table, badge, alert, empty state, page header, breadcrumb, stat card

### Prinsip implementasi frontend
- semua halaman admin mengikuti satu layout shell
- semua form dan tabel dibangun dari komponen reusable
- hindari styling inline per halaman
- status, badge, warna, dan icon harus punya aturan baku
- accessibility dasar wajib: focus states, contrast, label, error message

---

## 🏗️ Arsitektur Core yang Disepakati

### Layering
```text
Request / Livewire Action
    ↓
Controller / Livewire Component
    ↓
Service Layer
    ↓
Repository / Query Layer
    ↓
Model
    ↓
Database / Cache / Queue / External Services
```

### Aturan inti
- tidak ada query database langsung di controller atau Livewire
- business logic berada di service
- model fokus pada relasi, casts, scope
- UI reusable dibangun sebagai Blade component
- semua status penting menggunakan enum
- semua tabel utama menggunakan UUID
- soft delete untuk entity master
- audit log untuk aksi sensitif

---

## 🧩 Core Scope yang Wajib Selesai Dulu

### 1. Foundation Setup
- Laravel project setup
- environment configuration
- Docker/local dev stack
- PostgreSQL connection
- Redis connection
- code style, Pint, static analysis baseline

### 2. UI Foundation
- app layout
- auth layout
- reusable Blade components
- navigation shell
- form system dan table system

### 3. Authentication
- login/logout
- password reset
- profile basics
- session security
- account status checks

### 4. RBAC
- roles
- permissions
- middleware/policies
- navigation visibility by permission

### 5. User Core
- user CRUD
- activate/deactivate/suspend
- assign role
- audit logging

### 6. System Foundation
- school settings
- academic year active setting
- notification/email config minimal
- logging, exception handling, queue setup

### 7. Testing & Security Baseline
- auth tests
- permission tests
- user CRUD tests
- rate limit tests
- security headers/cookie/session review

---

## 🚀 Roadmap Fase Pengerjaan

## Phase 0 — Technical Blueprint
**Durasi:** 3-4 hari

### Tujuan
Mengunci keputusan arsitektur supaya implementasi tidak berubah-ubah di tengah jalan.

### Output
- final stack decision
- final folder structure
- naming convention
- coding rules
- module boundary
- MVP definition untuk fase core

### Deliverables
- dokumen core roadmap ini
- revisi index dokumentasi
- final source of truth untuk struktur proyek

---

## Phase 1 — Project Foundation
**Durasi:** 5-7 hari

### Fokus
Menyiapkan pondasi environment dan kerangka aplikasi.

### Pekerjaan
- setup Laravel 11
- install Livewire 3
- setup TailwindCSS
- setup PostgreSQL
- setup Redis
- setup Breeze auth scaffold
- setup basic Docker/dev environment
- setup linting/formatting
- setup env examples
- setup base providers, helpers, traits

### Deliverables
- project bisa dijalankan lokal
- auth scaffold tersedia
- database dan Redis terhubung
- base layout/app shell tersedia

---

## Phase 2 — Database & Domain Foundation
**Durasi:** 6-8 hari

### Fokus
Menyiapkan model dan skema data paling dasar.

### Pekerjaan
- migration UUID baseline
- schools table
- users table
- roles & permissions tables
- audit_logs table
- user_profiles atau profile strategy final
- school settings table
- notification config minimal
- academic_years baseline
- seeders untuk admin, roles, permissions

### Deliverables
- seluruh tabel foundation siap
- seeding environment development siap
- relasi inti antar entitas stabil

---

## Phase 3 — Authentication, Authorization, and Security
**Durasi:** 7-9 hari

### Fokus
Membangun akses sistem yang aman dan maintainable.

### Pekerjaan
- implement login/logout/reset password
- role-based middleware
- permission checks
- suspended/inactive user rules
- session hardening
- login throttling
- audit trail untuk auth event penting
- optional email verification
- basic account/profile page

### Deliverables
- web auth production-ready
- RBAC berjalan
- akses halaman sesuai role/permission
- auth tests dan permission tests berjalan

---

## Phase 4 — UI System & Admin Core
**Durasi:** 6-8 hari

### Fokus
Membangun fondasi antarmuka dan admin base yang reusable.

### Pekerjaan
- app layout
- topbar/sidebar
- responsive shell
- page header, breadcrumb
- form components
- modal/dialog components
- table patterns
- alert/flash message
- dashboard placeholder
- navigation by permission

### Deliverables
- design system awal selesai
- halaman admin konsisten
- komponen reusable siap dipakai modul lain

---

## Phase 5 — User, Role, and Permission Management
**Durasi:** 7-10 hari

### Fokus
Menjadikan sistem benar-benar siap dipakai sebagai base operasional.

### Pekerjaan
- user listing
- create/edit user
- assign role
- status management
- password reset by admin
- role & permission management UI minimal
- audit log viewer minimal
- search/filter/pagination

### Deliverables
- admin dapat mengelola user
- role & permission bisa dikontrol
- semua perubahan penting tercatat di audit log

---

## Phase 6 — Infrastructure Support
**Durasi:** 4-6 hari

### Fokus
Menyiapkan support system untuk scale dan maintainability.

### Pekerjaan
- Redis cache strategy
- queue worker setup
- email config page minimal
- Mailpit dev setup
- notification test flow
- exception handling standard
- logging channels
- cache invalidation rules

### Deliverables
- email flow dasar aktif
- queue siap dipakai modul berikutnya
- cache strategy jelas dan terdokumentasi

---

## Phase 7 — Hardening, QA, and Readiness Review
**Durasi:** 5-7 hari

### Fokus
Memastikan core cukup kuat sebelum modul fitur besar dimulai.

### Pekerjaan
- unit and feature tests
- permission regression tests
- validation review
- route protection review
- N+1 query review
- pagination and index review
- security checklist review
- documentation cleanup

### Deliverables
- core release candidate
- checklist readiness untuk masuk fase fitur
- daftar backlog teknis yang tersisa

---

## ⏱️ Estimasi Total Waktu

| Phase | Estimasi |
|------|----------|
| Phase 0 | 3-4 hari |
| Phase 1 | 5-7 hari |
| Phase 2 | 6-8 hari |
| Phase 3 | 7-9 hari |
| Phase 4 | 6-8 hari |
| Phase 5 | 7-10 hari |
| Phase 6 | 4-6 hari |
| Phase 7 | 5-7 hari |

**Total realistis:** `43-59 hari kerja`  
Dengan 5 hari kerja per minggu, estimasi menjadi sekitar **8-10 minggu**.

Jika dikerjakan sangat fokus oleh 1 developer berpengalaman, bisa lebih cepat. Jika sambil finalize requirement dan revisi desain, 10 minggu lebih realistis.

---

## ✅ Definition of Done untuk Core Foundation

Core dianggap selesai jika:
- project structure final dan konsisten
- auth web stabil dan aman
- roles dan permissions sudah enforce di UI dan route
- user management sudah usable
- Blade component system sudah reusable
- Redis dipakai untuk cache dan queue dasar
- email dasar bekerja di dev flow
- audit log dasar tersedia
- test penting lulus
- dokumentasi setup dan arsitektur sinkron

Jika poin-poin ini belum selesai, sebaiknya jangan masuk terlalu jauh ke modul fitur.

---

## 📌 Prioritas Setelah Core Selesai

Setelah core foundation kuat, baru tentukan prioritas feature berdasarkan nilai bisnis. Rekomendasi urutan bahas berikutnya:

1. Member Management
2. Academic Master Data
3. Attendance
4. Billing
5. Notifications lanjutan
6. Dashboard per role

Urutan final nanti sebaiknya ditentukan berdasarkan:
- fitur yang paling sering dipakai harian
- fitur yang paling cepat memberi dampak operasional
- dependency antar modul

---

## 📝 Rekomendasi Final

Untuk fondasi awal yang paling aman dan rapi:
- pakai **Laravel 11 + Blade + Livewire 3**
- pakai **PostgreSQL** sebagai database utama
- pakai **Redis** untuk cache dan queue
- pakai **Laravel Breeze** untuk web auth awal
- pakai **Laravel Sanctum** untuk API/mobile phase berikutnya
- pakai **Spatie Laravel Permission** untuk RBAC
- pakai **Laravel Mail + Mailpit** untuk email dev
- pakai **TailwindCSS + Blade components** untuk design system

Dengan setup ini, sistem tetap sederhana untuk memulai, tetapi cukup kuat untuk berkembang ke arsitektur yang lebih besar tanpa bongkar fondasi.
