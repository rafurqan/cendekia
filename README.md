# Cendekia

School management system berbasis `Laravel + Blade + Livewire` dengan fokus pada admin dashboard sekolah yang rapi, aman, dan scalable.

## Stack

- PHP 8.4+
- Laravel 13
- Blade
- Livewire 3 + Volt
- TailwindCSS
- PostgreSQL
- Redis
- Mailpit
- Spatie Laravel Permission
- Cloudflare R2 untuk media uploads

## Current Focus

Project saat ini sedang berada di fase `core foundation`, dengan prioritas:

- auth web yang aman
- auth API foundation dengan access token expiry dan refresh token rotation
- user, role, dan permission baseline
- staff master data baseline
- polymorphic user identity foundation
- admin UI foundation dengan sidebar modular
- audit log baseline yang aman dan ringan
- temporary password reminder yang non-blocking
- rule form interaktif: loading, anti double-submit, success/error feedback
- environment lokal yang konsisten
- testing dan dokumentasi setup

## Project Docs

Dokumen yang paling penting untuk mulai bekerja:

- [AGENT_START_HERE.md](AGENT_START_HERE.md)
- [14_core_foundation_prd_roadmap.md](14_core_foundation_prd_roadmap.md)
- [15_initial_setup_progress.md](15_initial_setup_progress.md)
- [16_testing_documentation.md](16_testing_documentation.md)
- [17_project_skill_stack.md](17_project_skill_stack.md)
- [18_project_start_charter.md](18_project_start_charter.md)

## Project Skills

Repo ini memakai project-scoped Codex skills di:

```text
.codex/skills/
```

Prioritas skill:

1. `cendekia-laravel-core`
2. `cendekia-admin-ui`
3. `planner`
4. `code-reviewer`
5. `test-driven-development`

## Setup Lokal

### 1. Install dependency

```bash
composer install
npm install
```

### 2. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

Isi `.env` sesuai environment lokal:

- PostgreSQL
- Redis
- Mailpit

### 3. Jalankan migration dan seeder

```bash
php artisan migrate:fresh --seed
```

### 4. Jalankan development server

```bash
composer dev
```

## Command Penting

### Jalankan server development

```bash
composer dev
```

### Jalankan test

```bash
composer test
```

### Format code

```bash
./vendor/bin/pint
```

### Cek route

```bash
php artisan route:list
```

## Current Gaps

Hal-hal yang masih harus dibereskan sebelum masuk jauh ke modul fitur:

- Mailpit end-to-end verification
- finalisasi `R2_URL` agar preview file publik dari R2 menghasilkan URL penuh
- inisialisasi git repo
- CI dasar
- static analysis (`Larastan`)
- scheduler atau cleanup policy untuk token dan background jobs
- redirect root `/` yang masih menampilkan welcome page Laravel

## Rules

- Jangan ubah keputusan stack tanpa alasan teknis yang jelas.
- Jangan kerjakan modul fitur besar sebelum core auth/user/role stabil.
- Current codebase menang atas dokumen lama yang belum diperbarui.
- Skill lokal project menang atas skill external.
- Update progress dan testing docs saat milestone berubah.
- Permission baru harus masuk ke registry dan tetap otomatis dimiliki `admin` serta `super_admin`.
- Gunakan event untuk sinyal internal, lalu persist histori admin ke `audit_logs`.
- Jangan simpan file, binary, atau base64 mentah ke log dan event context.
