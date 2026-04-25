# 📘 Cendekia — School Management System Documentation

> **Project:** Cendekia School Dashboard (School Management System)
> **Stack aktif:** Laravel 13 · Blade · Livewire 3 · PostgreSQL · Redis · Breeze session auth + Sanctum API auth foundation
> **Architecture:** Service Layer + modular admin foundation
> **Database:** PostgreSQL with UUID primary keys
> **Status implementasi:** Core foundation sedang dibangun
> **Last Updated:** 2026-04-22

> **Important:** Untuk context tercepat, baca [AGENT_START_HERE.md](AGENT_START_HERE.md) lebih dulu. Source of truth aktif adalah code sekarang + dokumen `15`, `16`, dan `18`.
>
> **Note 2026-04-22:** Baseline phase 1 yang sudah aktif sekarang mencakup session login web, auth API dengan refresh token rotation, management `users/roles/permissions`, shell admin modular berbasis sidebar, polymorphic user identity, dan audit log baseline. Untuk implementasi aktif, utamakan `AGENT_START_HERE`, `15_initial_setup_progress.md`, dan `16_testing_documentation.md`.
>
> **Note 2026-04-23:** Jika tujuannya adalah `build ulang` atau onboarding agent baru berdasarkan baseline aktif, mulai dari [v2/README.md](v2/README.md).

---

## 📚 Complete Documentation Index

### 📋 Feature Documentation
| # | Document | Status | Purpose |
|---|----------|--------|---------|
| 00 | [Project Structure](00_project_struktur.md) | ✅ Final | Base folder structure reference |
| 01 | [Dashboard Module](01_dashboard.md) | ✅ Final | Dashboard UI/UX per role |
| 02 | [Member Management](02_anggota.md) | ✅ Final | Student, Teacher, Staff, PPDB |
| 03 | [Administration](03_administrasi.md) | ✅ Final | Announcements, Inventory, Guest Book |
| 04 | [Finance Module](04_keuangan.md) | ✅ Final | Billing, Transactions, Savings |
| 05 | [Card System](05_kartu.md) | ✅ Final | E-money card, Top-up, Withdrawal |
| 06 | [Academic Module](06_akademik.md) | ✅ Final | Classes, Subjects, Schedules |
| 07 | [Student Affairs](07_kesiswaan.md) | ✅ Final | Violations, Achievements, Health |

### 🔧 Technical Documentation (NEW)
| # | Document | Status | Purpose |
|---|----------|--------|---------|
| 08 | [Database Schema & ERD](08_database_schema.md) | ✅ Final | Complete PostgreSQL schema |
| 09 | [Authentication & Tokens](09_authentication.md) | ✅ Final | Login, Refresh Token, Inactivity Logout |
| 10 | [RBAC & Permissions](10_rbac_permissions.md) | ✅ Final | 6 roles, 50+ permissions, permission matrix |
| 11 | [Project Structure & Scalability](11_project_structure.md) | ✅ Final | Folder structure, design patterns, best practices |
| 12 | [Notification System](12_notifications.md) | ✅ Final | Email, SMTP config, templates, queue jobs |
| 13 | [Development Tasks & Roadmap](13_development_tasks.md) | ✅ Final | 41 tasks across 8 phases, 16 weeks |
| 14 | [Core Foundation PRD & Roadmap](14_core_foundation_prd_roadmap.md) | ✅ Final | Stack decisions, core phases, estimates, readiness criteria |
| 15 | [Initial Setup Progress](15_initial_setup_progress.md) | ✅ Draft | Current implementation progress for the core setup phase |
| 16 | [Testing Documentation](16_testing_documentation.md) | ✅ Draft | Setup verification, test commands, and validation checklist |
| 17 | [Project Skill Stack](17_project_skill_stack.md) | ✅ Draft | Repo-scoped skill priority and usage rules for Cendekia |
| 18 | [Project Start Charter](18_project_start_charter.md) | ✅ Draft | Locked starting rules, current gaps, and readiness criteria |
| 19 | [Website Demo Notes](19_website_demo_notes.md) | ✅ Draft | Rangkuman awal demo untuk konteks website/back office |
| 20 | [PPDB Concept Blueprint](20_ppdb_concept_blueprint.md) | ✅ Draft | Pegangan konsep PPDB sebelum implementasi final |
| 21 | [Lotus/Skoola Reference Audit](21_lotus_reference_audit.md) | ✅ Draft | Ringkasan video/dokumen referensi Lotus untuk arah UI dan cakupan produk |
| 22 | [Anggota & PPDB Completion Plan](22_anggota_ppdb_completion_plan.md) | ✅ Draft | Roadmap aktif menyelesaikan Anggota, PPDB website, form pendaftaran, dan data pendaftar |
| 23 | [Skoola Backoffice Administrasi Reference](23_skoola_backoffice_administrasi_reference.md) | ✅ Reference | Peta menu Administrasi Skoola untuk acuan fitur |
| 24 | [Administrasi Module Blueprint](24_administrasi_module_blueprint.md) | ✅ Draft | Blueprint dan status implementasi fondasi Administrasi Cendekia |

### ⚡ Quick Context
| Document | Purpose |
|---|---------|
| [AGENT_START_HERE.md](AGENT_START_HERE.md) | Entry point cepat untuk agent/sesi baru agar tahu file mana yang perlu dibaca dulu |
| [v2/README.md](v2/README.md) | Paket dokumentasi rebuild yang dipisah per PRD, env, flow, testing, skill, breakdown, dan TBD |
| [21_lotus_reference_audit.md](21_lotus_reference_audit.md) | Referensi visual/produk dari file Lotus/Skoola di desktop |
| [22_anggota_ppdb_completion_plan.md](22_anggota_ppdb_completion_plan.md) | Fokus kerja aktif untuk menuntaskan Anggota sampai PPDB siap dipakai |

### ✅ Phase 1 Active Baseline
- Login web berbasis session untuk dashboard internal
- Login API berbasis Sanctum + refresh token custom
- Management `users`, `roles`, `permissions`, dan `audit_logs`
- Management `staff` dengan master data dasar, upload foto, dan halaman create/edit terpisah
- Modul `Administrasi` sekarang aktif untuk Tagihan, Inventaris, Pengumuman, Donasi, Whatsapp, dan Buku Tamu
- Media upload staf diarahkan ke `Cloudflare R2`
- Pagination reusable via `PaginatedResult` dan `SingleResult`
- Sidebar modular dengan grouping fitur sesuai modul sekolah
- Relasi polymorph `users.profileable` ke staf, guru, siswa, dan orang tua
- Audit trail persisten yang dipisahkan dari runtime event internal
- Form admin mulai memakai rule interaktif loading + anti double-submit + feedback + overlay submit + skeleton list

---

## 🎯 Key System Specifications

### Authentication & Authorization
- **Web Auth:** Breeze session-based authentication
- **API Auth:** Laravel Sanctum (access token + refresh token)
- **Access Token:** 2 hours (auto-expires)
- **Refresh Token:** 30 days (can refresh access token)
- **Inactivity Timeout:** 30 days (auto-logout if unused)
- **Token Endpoints:**
  - `POST /api/v1/auth/login` - Get access + refresh tokens
  - `POST /api/v1/auth/refresh` - Get new access token
  - `POST /api/v1/auth/logout` - Revoke tokens
  - `GET /api/v1/auth/me` - Get current user profile

### Role-Based Access Control (RBAC)
```
6 System Roles:
├─ Admin (full access)
├─ Staff (finance, admin, members)
├─ Guru (academic, attendance, grading)
├─ Siswa (view-only academic, announcements)
├─ Orang Tua (view-only child's data)
└─ Public (PPDB registration only)

50+ Permissions organized by module:
├─ users, roles, permissions, settings
├─ students, teachers, staff, parents, ppdb
├─ classes, subjects, schedules
├─ attendance, assignments, grades, reports
├─ billing, transactions, cards, cashbox
├─ announcements, inventory, audit_logs
└─ (more per feature)
```

### Database Architecture
- **Primary Key:** UUID v4 (all tables)
- **Naming:** snake_case for columns, tables
- **Timestamps:** created_at, updated_at for all tables
- **Soft Deletes:** deleted_at nullable for data recovery
- **Audit Trail:** All user actions logged in audit_logs table
- **Multi-Tenant:** school_id for school isolation

### Notification System
- **Email:** Primary notification channel (configurable SMTP per school)
- **Template-Based:** Reusable templates with variable replacement
- **Async Delivery:** Queue jobs for non-blocking sends
- **Retry Logic:** Auto-retry failed emails up to 3 times
- **Future:** SMS & Push notifications
- **Admin Config UI:** Livewire component for SMTP settings

### Project Structure
- **Architecture:** Service Layer + Clean Architecture
- **Design Patterns:** Repository, Observer, Strategy
- **Code Organization:** Grouped by feature/domain
- **Scalability:** Optimized for 10,000+ users with proper caching
- **Testing:** Unit + Feature tests (70%+ coverage target)

---

## 👥 User Roles & Permissions Quick Reference

### Admin
- ✅ Full system access
- ✅ User management (create, edit, delete, suspend)
- ✅ Role & permission management
- ✅ School configuration
- ✅ View all data
- ✅ Audit logs

### Staff
- ✅ Student/Teacher/Parent management
- ✅ PPDB review
- ✅ Billing & transactions
- ✅ Card top-up management
- ✅ Inventory management
- ⛔ Cannot manage users or roles

### Guru (Teacher)
- ✅ Manage own classes & subjects
- ✅ Input attendance
- ✅ Grade input & management
- ✅ Create assignments & grade submissions
- ✅ Generate report cards
- ✅ View student violations/achievements
- ⛔ Can only access own classes

### Siswa (Student)
- ✅ View own grades, schedule, attendance
- ✅ View assignments & submit work
- ✅ View card balance & transactions
- ✅ View announcements
- ⛔ View-only, limited to own data

### Orang Tua (Parent)
- ✅ Monitor child's academic progress
- ✅ View child's grades, attendance, schedule
- ✅ View child's billing status
- ✅ View announcements
- ⛔ View-only, limited to child's data

### Public
- ✅ Access PPDB registration form (no login)
- ⛔ No other access

---

## 🗄️ Core Database Tables (Phase 1)

```
schools               ← Multi-tenant support
├── roles             ← 6 system roles
│   ├── permissions   ← 50+ permissions
│   └── role_permissions (pivot)
├── users             ← All user accounts
│   ├── api_tokens    ← Auth tokens (access + refresh)
│   ├── user_profiles ← Extended user data (student, teacher, etc)
│   └── audit_logs    ← Activity logging
├── academic_years    ← Tahun ajaran (active academic term)
│   └── classrooms    ← Classes (7A, 7B, etc)
├── notification_configs      ← SMTP settings per school
├── notification_templates    ← Email templates
└── notifications             ← Sent notification log
```

---

## 🚀 Development Roadmap (16 Weeks)

### Phase 1: Core Foundation (Week 1-2)
- Project setup, database, authentication, RBAC, user management
- **Deliverables:** Secure foundation, ready for member management

### Phase 2: Member Management (Week 3-4)
- Student, Teacher, Staff, Parent management + PPDB registration
- **Deliverables:** Complete member lifecycle

### Phase 3: Academic Core (Week 5-6)
- Classes, Subjects, Schedules, Student enrollment
- **Deliverables:** Academic structure ready

### Phase 4: Academic Operations (Week 7-8)
- Attendance, Assignments, Grades, Report Cards
- **Deliverables:** Complete academic workflow

### Phase 5: Financial System (Week 9-10)
- Billing, Transactions, Cashbox, Student cards/savings
- **Deliverables:** Complete financial management

### Phase 6: Admin Features (Week 11-12)
- Announcements, Inventory, Violations, Achievements, Health
- **Deliverables:** Administrative features complete

### Phase 7: Dashboards & Notifications (Week 13-14)
- Admin/Teacher/Student/Parent dashboards, Email system
- **Deliverables:** User interfaces + notifications working

### Phase 8: Quality & Deployment (Week 15-16)
- Testing, documentation, Docker, deployment, security hardening
- **Deliverables:** Production-ready application

---

## 📋 Getting Started Checklist

### Before Starting Development
- [ ] Read [Authentication & Tokens](09_authentication.md)
- [ ] Read [RBAC & Permissions](10_rbac_permissions.md)
- [ ] Read [Project Structure & Scalability](11_project_structure.md)
- [ ] Review [Database Schema](08_database_schema.md)
- [ ] Review [Development Tasks](13_development_tasks.md)

### Development Setup (Day 1)
```bash
# Clone & setup
git clone <repo>
cd cendekia
cp .env.example .env

# Database
docker-compose up
php artisan migrate
php artisan seed

# Start dev server
php artisan serve
```

### Phase 1 Implementation Order
1. Database migrations & seeders
2. Authentication (login, refresh, logout)
3. RBAC system (roles, permissions, middleware)
4. User CRUD API
5. School configuration
6. Documentation & setup guide

---

## 🔐 Key Security Features

- ✅ Bcrypt password hashing
- ✅ Sanctum token-based authentication
- ✅ Rate limiting (prevent brute force)
- ✅ CORS protection
- ✅ SQL injection prevention (Eloquent ORM)
- ✅ XSS prevention (Blade escaping)
- ✅ CSRF protection (Laravel tokens)
- ✅ Audit logging (all changes tracked)
- ✅ Encryption for sensitive data (SMTP passwords, API keys)
- ✅ Role-based access control per endpoint

---

## 📈 Performance Features

- ✅ Eager loading (prevent N+1 queries)
- ✅ Query caching (frequently accessed data)
- ✅ Database indexing (70+ indexes)
- ✅ Pagination (limit result sets)
- ✅ Response compression (API)
- ✅ Redis caching (permissions, settings, configs)
- ✅ Async queue jobs (heavy operations)
- ✅ Database connection pooling

---

## 📞 Support & Documentation

### For Feature Details
- See module documentation (01-07 files)
- Each document has: description, flow, fields, business rules

### For Technical Details
- Database: [08_database_schema.md](08_database_schema.md)
- Auth: [09_authentication.md](09_authentication.md)
- Permissions: [10_rbac_permissions.md](10_rbac_permissions.md)
- Architecture: [11_project_structure.md](11_project_structure.md)
- Notifications: [12_notifications.md](12_notifications.md)
- Tasks: [13_development_tasks.md](13_development_tasks.md)

### For Development Tasks
- See [Development Tasks & Roadmap](13_development_tasks.md)
- 41 tasks grouped by phase with dependencies
- Subtasks, duration, priority, and deliverables documented

Phase 4 — Keuangan & Kartu
  └─ Tagihan, Transaksi, Kartu siswa

Phase 5 — Kesiswaan
  └─ Pelanggaran, Prestasi, Perizinan

Phase 6 — Administrasi
  └─ Inventaris, Pengumuman, WhatsApp

Phase 7 — Dashboard & Reporting
  └─ Aggregasi data, Grafik, Export
```

---

> 📌 **Catatan:** Setiap file modul memiliki section `## ❗ GAP / TBD` yang wajib di-update setelah diskusi atau keputusan teknis diambil. File ini adalah living document.
