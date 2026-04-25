# 17 — Project Skill Stack

> **Project:** Cendekia
> **Scope:** Repo-scoped Codex skills and usage priority
> **Last Updated:** 2026-04-22

---

## Tujuan

Dokumen ini mengunci skill yang dipakai untuk project `Cendekia` agar workflow Codex konsisten dan tidak berubah-ubah tiap sesi.

Semua skill project disimpan di:

```text
.codex/skills/
```

---

## Prioritas Skill

Gunakan urutan prioritas ini:

1. `cendekia-laravel-core`
2. `cendekia-admin-ui`
3. `planner`
4. `code-reviewer`
5. `test-driven-development`

Jika ada konflik:

1. Skill project lokal (`cendekia-*`) menang atas skill external.
2. Current codebase menang atas dokumen lama.
3. Skill external dipakai sebagai pendukung workflow, bukan source of truth project.

---

## Skill yang Dipakai

### 1. `cendekia-laravel-core`
**Jenis:** local project skill  
**Fungsi:** aturan utama untuk arsitektur Laravel, auth, RBAC, migration, testing, dokumentasi, dan baseline implementasi.

### 2. `cendekia-admin-ui`
**Jenis:** local project skill  
**Fungsi:** aturan UI/UX admin agar antarmuka tetap calm, friendly, rapi, dan tidak norak.
Catatan implementasi aktif:
- semua form admin harus menampilkan loading state
- tombol submit harus mencegah double click saat request berjalan
- UI harus selalu memberi feedback sukses atau error yang jelas
- submit form utama sebaiknya memakai loading overlay terpusat, bukan hanya spinner kecil di tombol
- submit form `wire:submit` sebaiknya juga mengunci UI global selama request berjalan, kecuali ada alasan eksplisit untuk opt-out
- aksi destruktif atau konfirmasi modal juga harus disable selama request dan menampilkan loading text yang jelas
- list/table yang reactive sebaiknya memakai skeleton saat refresh data
- halaman admin sebaiknya memakai breadcrumb yang rapi dan konsisten di area header
- modul sidebar dengan pola ikon-di-atas sebaiknya tetap kompak dan mendekati bentuk kotak

### 3. `planner`
**Jenis:** external skill  
**Sumber:** `am-will/codex-skills`  
**Fungsi:** membuat planning fase, sprint, dan breakdown task yang lebih rapi.

### 4. `code-reviewer`
**Jenis:** external skill  
**Sumber:** `vadimcomanescu/codex-skills`  
**Fungsi:** review perubahan dengan fokus correctness, safety, maintainability, dan test coverage.

### 5. `test-driven-development`
**Jenis:** external skill  
**Sumber:** `vadimcomanescu/codex-skills`  
**Fungsi:** mendorong workflow red-green-refactor untuk perubahan behavior penting.

---

## Kapan Dipakai

### Untuk pekerjaan core/backend
- pakai `cendekia-laravel-core`

### Untuk UI admin, dashboard, form, table, layout
- pakai `cendekia-admin-ui`
- tetap patuhi `cendekia-laravel-core`

### Untuk menyusun fase atau task implementation
- pakai `planner`

### Untuk review perubahan besar atau sensitif
- pakai `code-reviewer`

### Untuk bugfix/fitur yang behavior-nya krusial
- pakai `test-driven-development`

---

## Catatan

- Skill external sengaja dipilih sedikit agar stack tetap fokus.
- Skill frontend publik yang terlalu artistik tidak dijadikan skill utama project.
- Jika nanti ada skill tambahan, dokumen ini harus diperbarui agar prioritas tetap jelas.
