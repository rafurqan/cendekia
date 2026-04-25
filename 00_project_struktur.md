# 00 — Project Structure & Architecture

> **Stack:** Laravel · Blade · Livewire · PostgreSQL
> **Prinsip:** Clean Architecture · Service Layer · Reusable Components
> **Last Updated:** 2025

---

## 📁 Struktur Folder Laravel (Full)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   └── Api/                        ← khusus endpoint mobile
│   │       ├── V1/
│   │       │   ├── AuthController.php
│   │       │   ├── StudentController.php
│   │       │   └── ...
│   │       └── ApiController.php       ← base controller API
│   │
│   ├── Livewire/                       ← semua Livewire component
│   │   ├── Dashboard/
│   │   │   └── DashboardStats.php
│   │   ├── Member/
│   │   │   ├── StudentTable.php
│   │   │   ├── StudentForm.php
│   │   │   ├── TeacherTable.php
│   │   │   ├── TeacherForm.php
│   │   │   └── Ppdb/
│   │   │       ├── PpdbTable.php
│   │   │       └── PpdbReview.php
│   │   ├── Academic/
│   │   │   ├── AttendanceDaily.php
│   │   │   ├── AttendanceSubject.php
│   │   │   ├── GradeInput.php
│   │   │   ├── AssignmentTable.php
│   │   │   └── ReportCard.php
│   │   ├── Finance/
│   │   │   ├── BillingTable.php
│   │   │   ├── BillingForm.php
│   │   │   ├── TransactionTable.php
│   │   │   └── SavingTable.php
│   │   ├── Card/
│   │   │   ├── CardTable.php
│   │   │   ├── TopupForm.php
│   │   │   └── WithdrawalForm.php
│   │   ├── StudentAffairs/
│   │   │   ├── ViolationTable.php
│   │   │   ├── ViolationForm.php
│   │   │   ├── PermitTable.php
│   │   │   ├── AchievementTable.php
│   │   │   ├── TahfidzProgress.php
│   │   │   └── BullyingReport.php
│   │   └── Administration/
│   │       ├── AnnouncementTable.php
│   │       ├── AnnouncementForm.php
│   │       ├── InventoryTable.php
│   │       └── GuestBook.php
│   │
│   └── Middleware/
│       ├── CheckRole.php
│       └── ApiAuthenticate.php
│
├── Models/                             ← satu file per tabel
│   ├── User.php
│   ├── Student.php
│   ├── Teacher.php
│   ├── Staff.php
│   ├── PpdbRegistration.php
│   ├── StudentParent.php
│   ├── AcademicYear.php
│   ├── ClassRoom.php
│   ├── Subject.php
│   ├── Schedule.php
│   ├── DailyAttendance.php
│   ├── SubjectAttendance.php
│   ├── Assignment.php
│   ├── AssignmentSubmission.php
│   ├── StudentGrade.php
│   ├── ReportCard.php
│   ├── BillingTemplate.php
│   ├── StudentBilling.php
│   ├── Transaction.php
│   ├── Cashbox.php
│   ├── StudentSaving.php
│   ├── SavingTransaction.php
│   ├── Card.php
│   ├── CardTopup.php
│   ├── CardWithdrawal.php
│   ├── CardTransaction.php
│   ├── Activity.php
│   ├── StudentAchievement.php
│   ├── ViolationCategory.php
│   ├── StudentViolation.php
│   ├── StudentPermit.php
│   ├── StudentHealth.php
│   ├── BullyingReport.php
│   ├── TahfidzProgress.php
│   ├── Announcement.php
│   ├── InventoryItem.php
│   ├── InventoryLoan.php
│   ├── GuestBook.php
│   ├── Donation.php
│   ├── Notification.php
│   └── WhatsappLog.php
│
├── Services/                           ← business logic, BUKAN di controller
│   ├── PpdbService.php
│   ├── StudentService.php
│   ├── AttendanceService.php
│   ├── GradeService.php
│   ├── BillingService.php
│   ├── CardService.php
│   ├── ViolationService.php
│   ├── NotificationService.php
│   └── WhatsappService.php
│
├── Repositories/                       ← query layer (opsional tapi recommended)
│   ├── StudentRepository.php
│   ├── AttendanceRepository.php
│   ├── BillingRepository.php
│   └── ...
│
├── Actions/                            ← single-purpose action class
│   ├── Ppdb/
│   │   ├── AcceptPpdbApplicant.php
│   │   └── RejectPpdbApplicant.php
│   ├── Student/
│   │   └── PromoteStudentToNextClass.php
│   ├── Billing/
│   │   ├── GenerateBillingForClass.php
│   │   └── MarkBillingAsPaid.php
│   └── Card/
│       ├── TopupCard.php
│       └── BlockCard.php
│
├── Enums/                              ← semua enum, jangan pakai string literal
│   ├── UserRole.php
│   ├── StudentStatus.php
│   ├── AttendanceStatus.php
│   ├── BillingStatus.php
│   ├── CardStatus.php
│   ├── ViolationLevel.php
│   └── PpdbStatus.php
│
├── Traits/
│   ├── HasUuid.php                     ← auto-assign UUID
│   └── HasAuditLog.php                 ← created_by, updated_by
│
└── Exceptions/
    ├── InsufficientBalanceException.php
    ├── CardBlockedException.php
    └── BillingAlreadyPaidException.php

resources/
├── views/
│   ├── layouts/
│   │   ├── app.blade.php               ← shell utama (sidebar + topbar)
│   │   ├── auth.blade.php              ← layout login
│   │   ├── public.blade.php            ← layout PPDB (tanpa login)
│   │   └── print.blade.php             ← layout cetak rapor/tagihan
│   │
│   ├── components/                     ← Blade Component (reusable UI)
│   │   ├── button.blade.php
│   │   ├── badge.blade.php
│   │   ├── card.blade.php
│   │   ├── modal.blade.php
│   │   ├── table/
│   │   │   ├── index.blade.php
│   │   │   ├── header.blade.php
│   │   │   └── row.blade.php
│   │   ├── form/
│   │   │   ├── input.blade.php
│   │   │   ├── select.blade.php
│   │   │   ├── textarea.blade.php
│   │   │   └── file-upload.blade.php
│   │   └── stat-card.blade.php
│   │
│   └── livewire/                       ← view untuk tiap Livewire component
│       ├── dashboard/
│       │   └── dashboard-stats.blade.php
│       ├── member/
│       │   ├── student-table.blade.php
│       │   ├── student-form.blade.php
│       │   └── ppdb/
│       │       └── ppdb-table.blade.php
│       ├── academic/
│       │   ├── attendance-daily.blade.php
│       │   ├── grade-input.blade.php
│       │   └── report-card.blade.php
│       ├── finance/
│       │   ├── billing-table.blade.php
│       │   └── transaction-table.blade.php
│       ├── card/
│       │   ├── card-table.blade.php
│       │   └── topup-form.blade.php
│       ├── student-affairs/
│       │   ├── violation-table.blade.php
│       │   └── permit-table.blade.php
│       └── administration/
│           ├── announcement-table.blade.php
│           └── inventory-table.blade.php
│
routes/
├── web.php                             ← web routes (dashboard)
├── api.php                             ← API routes untuk mobile
└── auth.php                            ← login/logout routes

database/
├── migrations/
│   └── [timestamp]_create_*.php       ← 1 file per tabel
├── seeders/
│   ├── DatabaseSeeder.php
│   ├── RoleSeeder.php
│   ├── AcademicYearSeeder.php
│   └── AdminUserSeeder.php
└── factories/
    ├── StudentFactory.php
    └── ...
```

---

## 🧩 Blade vs Livewire — Kapan Pakai Yang Mana

### Blade Component (`resources/views/components/`)
- Murni UI, tidak punya state, tidak ada PHP logic
- Dipanggil dengan tag `<x-nama-komponen>`
- Reusable di mana saja: di layout, di livewire view, di halaman biasa

```blade
{{-- Definisi: resources/views/components/badge.blade.php --}}
@props(['color' => 'gray', 'label'])
<span class="badge badge--{{ $color }}">{{ $label }}</span>

{{-- Pemakaian di mana saja --}}
<x-badge color="green" label="Aktif" />
<x-badge color="red" label="Overdue" />
```

**Gunakan Blade Component untuk:**
- Button, badge, label, pill
- Card wrapper
- Modal shell (tanpa logic buka/tutup)
- Form input, select, textarea (styling konsisten)
- Stat card (angka + label)
- Alert / flash message
- Avatar / inisial user
- Empty state
- Pagination display

---

### Livewire Component (`app/Http/Livewire/`)
- Punya state PHP (`public $search`, `public $selectedId`)
- Bisa update tampilan tanpa reload halaman
- Satu komponen = satu fitur / satu area

```php
// app/Http/Livewire/Member/StudentTable.php
class StudentTable extends Component
{
    public string $search = '';
    public string $statusFilter = '';
    public int $perPage = 20;

    public function render(): View
    {
        $students = $this->studentService->getPaginated(
            search: $this->search,
            status: $this->statusFilter,
            perPage: $this->perPage,
        );

        return view('livewire.member.student-table', compact('students'));
    }
}
```

**Gunakan Livewire Component untuk:**
- Tabel dengan search / filter / sort / pagination
- Form create/edit dengan validasi realtime
- Modal konfirmasi (hapus, approve, reject)
- Input presensi (list siswa + toggle status)
- Input nilai (grid per mapel)
- Dashboard stats yang perlu refresh
- Notifikasi counter (badge angka di sidebar)

---

### Layout Blade (`resources/views/layouts/`)
- Shell statis: sidebar, topbar, footer
- Tidak perlu Livewire karena tidak reactive
- Komponen Livewire di-embed di dalam layout

```blade
{{-- resources/views/layouts/app.blade.php --}}
<!DOCTYPE html>
<html>
<head>
    @livewireStyles
</head>
<body>
    <div class="shell">
        <aside class="sidebar">
            {{-- navigasi modul --}}
            @include('partials.sidebar-nav')
        </aside>

        <main class="content">
            @yield('content')
        </main>
    </div>

    @livewireScripts
</body>
</html>
```

```blade
{{-- resources/views/member/students/index.blade.php --}}
@extends('layouts.app')

@section('content')
    <livewire:member.student-table />
@endsection
```

---

## 🔄 Alur Data — Wajib Diikuti

```
Request (Web/API)
    ↓
Controller / Livewire Component
    ↓ (tidak boleh ada query DB di sini)
Service Layer          ← business logic di sini
    ↓
Repository (opsional)  ← query builder / Eloquent
    ↓
Model → Database
    ↓
Return ke View / JSON Response
```

### Aturan ketat:
- Controller hanya: terima request → panggil service → return response
- Livewire hanya: handle state UI → panggil service → update view
- **Tidak boleh ada Eloquent query langsung di Controller atau Livewire**
- Model hanya definisi relasi, cast, scope — tidak ada business logic
- Service boleh memanggil service lain, tapi harus hati-hati circular dependency

---

## 🗂️ Routing Pattern

### Web Routes (`routes/web.php`)
```php
// Grup per modul, dengan middleware role
Route::middleware(['auth', 'role:admin,staff'])->group(function () {

    // Member
    Route::prefix('members')->name('members.')->group(function () {
        Route::get('/students',         [MemberController::class, 'students'])->name('students');
        Route::get('/teachers',         [MemberController::class, 'teachers'])->name('teachers');
        Route::get('/ppdb',             [MemberController::class, 'ppdb'])->name('ppdb');
    });

    // Academic
    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/attendance/daily', [AcademicController::class, 'daily'])->name('attendance.daily');
        Route::get('/grades',           [AcademicController::class, 'grades'])->name('grades');
        Route::get('/report-cards',     [AcademicController::class, 'reportCards'])->name('report-cards');
    });

    // Finance
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/billings',         [FinanceController::class, 'billings'])->name('billings');
        Route::get('/transactions',     [FinanceController::class, 'transactions'])->name('transactions');
    });
});

// Guru punya akses berbeda
Route::middleware(['auth', 'role:teacher'])->group(function () {
    Route::get('/my-classes',           [TeacherController::class, 'myClasses'])->name('teacher.classes');
});

// PPDB publik (tanpa login)
Route::prefix('ppdb')->name('ppdb.')->group(function () {
    Route::get('/',                     [PpdbController::class, 'index'])->name('index');
    Route::post('/register',            [PpdbController::class, 'register'])->name('register');
    Route::get('/check/{number}',       [PpdbController::class, 'check'])->name('check');
});
```

### API Routes (`routes/api.php`)
```php
Route::prefix('v1')->group(function () {

    // Public
    Route::post('/auth/login',          [AuthController::class, 'login']);
    Route::post('/auth/refresh',        [AuthController::class, 'refresh']);

    // Authenticated
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/profile',          [ProfileController::class, 'show']);

        // Siswa
        Route::middleware('role:student')->prefix('student')->group(function () {
            Route::get('/schedule',     [StudentController::class, 'schedule']);
            Route::get('/attendance',   [StudentController::class, 'attendance']);
            Route::get('/grades',       [StudentController::class, 'grades']);
            Route::get('/card',         [StudentController::class, 'card']);
            Route::get('/assignments',  [StudentController::class, 'assignments']);
        });

        // Orang tua
        Route::middleware('role:parent')->prefix('parent')->group(function () {
            Route::get('/children',     [ParentController::class, 'children']);
            Route::get('/billing',      [ParentController::class, 'billing']);
            Route::get('/attendance',   [ParentController::class, 'childAttendance']);
        });

        // Guru (mobile)
        Route::middleware('role:teacher')->prefix('teacher')->group(function () {
            Route::get('/schedule',     [TeacherController::class, 'schedule']);
            Route::post('/attendance',  [TeacherController::class, 'submitAttendance']);
        });

        // Notifikasi (semua role)
        Route::get('/notifications',    [NotificationController::class, 'index']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    });
});
```

---

## 🔐 Role & Permission Pattern

### Setup (Spatie Laravel Permission)
```php
// Enum role — tidak boleh pakai string literal langsung
enum UserRole: string
{
    case Admin   = 'admin';
    case Staff   = 'staff';
    case Teacher = 'teacher';
    case Student = 'student';
    case Parent  = 'parent';
}
```

### Middleware check role
```php
// Cara 1: di route
Route::middleware('role:admin,staff')

// Cara 2: di Livewire component
public function mount(): void
{
    $this->authorize('view-students');
    // atau
    abort_unless(auth()->user()->hasRole(['admin', 'staff']), 403);
}

// Cara 3: di blade view
@role('admin')
    <x-button label="Hapus" />
@endrole
```

---

## 🧱 Konvensi Naming (Wajib Konsisten)

### Model
- Singular, PascalCase: `Student`, `ClassRoom`, `BillingTemplate`
- Nama tabel: plural, snake_case: `students`, `class_rooms`, `billing_templates`

### Livewire Component
- Nama class: `StudentTable`, `BillingForm`, `AttendanceDaily`
- Tag di blade: `<livewire:member.student-table />`
- File: `app/Http/Livewire/Member/StudentTable.php`
- View: `resources/views/livewire/member/student-table.blade.php`

### Blade Component
- Nama file: `button.blade.php`, `stat-card.blade.php`
- Tag di blade: `<x-button>`, `<x-stat-card>`
- Folder component: `resources/views/components/`

### Service
- `StudentService`, `BillingService`, `CardService`
- Method: `getAll()`, `getById()`, `create()`, `update()`, `delete()`

### Action
- Satu action = satu operasi spesifik
- Nama: `AcceptPpdbApplicant`, `GenerateBillingForClass`, `MarkBillingAsPaid`
- Method tunggal: `execute()`

### Migration
- Format: `create_students_table`, `add_status_to_students_table`
- Satu migration per tabel baru
- Jangan ubah migration lama — buat migration baru untuk perubahan

---

## 📦 Blade Component Reusable — Daftar Wajib Dibuat

Buat ini sebelum mulai modul apapun. Semua modul akan memakai komponen ini.

| Komponen | Tag | Props |
|----------|-----|-------|
| Button | `<x-button>` | `label`, `type`, `variant`, `size`, `wire:click` |
| Badge | `<x-badge>` | `label`, `color` |
| Card | `<x-card>` | `title`, `subtitle` (slot) |
| Modal | `<x-modal>` | `id`, `title` (slot) |
| Stat Card | `<x-stat-card>` | `label`, `value`, `icon` |
| Alert | `<x-alert>` | `type`, `message` |
| Empty State | `<x-empty-state>` | `message`, `icon` |
| Page Header | `<x-page-header>` | `title`, `subtitle` |
| Breadcrumb | `<x-breadcrumb>` | `items` (array) |
| Form Input | `<x-form.input>` | `label`, `name`, `type`, `error` |
| Form Select | `<x-form.select>` | `label`, `name`, `options`, `error` |
| Form Textarea | `<x-form.textarea>` | `label`, `name`, `error` |
| Table | `<x-table>` | `headers` (slot body) |
| Avatar | `<x-avatar>` | `name`, `photo` |
| Confirm Dialog | `<x-confirm>` | `id`, `message`, `action` |

---

## ⚙️ Livewire Pattern — Template Standar

Setiap Livewire component mengikuti pola ini:

```php
<?php

namespace App\Http\Livewire\Member;

use App\Services\StudentService;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\View\View;

class StudentTable extends Component
{
    use WithPagination;

    // State publik (reactive)
    public string $search = '';
    public string $statusFilter = 'active';
    public int $perPage = 20;
    public ?string $selectedId = null;
    public bool $showModal = false;

    // Reset pagination saat filter berubah
    protected $queryString = ['search', 'statusFilter'];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    // Action
    public function openDetail(string $id): void
    {
        $this->selectedId = $id;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->selectedId = null;
    }

    // Render — selalu inject service via constructor atau method
    public function render(StudentService $service): View
    {
        $students = $service->getPaginated(
            search: $this->search,
            status: $this->statusFilter,
            perPage: $this->perPage,
        );

        return view('livewire.member.student-table', compact('students'));
    }
}
```

---

## 🗃️ Database Convention

```php
// Semua tabel wajib pakai UUID + timestamps + soft delete (opsional)
Schema::create('students', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->uuid('user_id')->index();
    $table->string('nis')->unique();
    $table->string('nisn')->unique()->nullable();
    $table->string('full_name');
    $table->enum('status', ['active', 'inactive', 'alumni', 'transferred'])
          ->default('active');
    $table->uuid('class_id')->nullable()->index();
    $table->timestamps();
    $table->softDeletes();              // untuk data historis

    $table->foreign('user_id')->references('id')->on('users');
    $table->foreign('class_id')->references('id')->on('class_rooms');
});

// Model wajib pakai HasUuid trait
class Student extends Model
{
    use HasUuid, SoftDeletes;

    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [...];

    protected $casts = [
        'birth_date' => 'date',
        'status' => StudentStatus::class,   // pakai Enum
    ];
}
```

---

## 🔗 Dependency Injection Pattern

```php
// Service di-inject via constructor, bukan new Class()
class BillingService
{
    public function __construct(
        private readonly StudentRepository $studentRepository,
        private readonly NotificationService $notificationService,
        private readonly WhatsappService $whatsappService,
    ) {}

    public function generateBillingForClass(string $classId, string $templateId): void
    {
        $students = $this->studentRepository->getActiveByClass($classId);

        foreach ($students as $student) {
            // ... buat billing
            $this->notificationService->send($student->user_id, ...);
        }
    }
}

// Bind di AppServiceProvider jika perlu interface
$this->app->bind(StudentRepositoryInterface::class, StudentRepository::class);
```

---

## 📋 Urutan Implementasi (Core First — Jangan Lompat)

```
Phase 0 — Foundation (WAJIB SELESAI DULU)
  ├── Install & setup Laravel + Livewire + Spatie Permission
  ├── Setup UUID trait
  ├── Migration: users, roles
  ├── Auth (login, logout, session)
  ├── Layout blade (sidebar, topbar)
  └── Semua Blade Component reusable (button, badge, modal, dll)

Phase 1 — Master Data
  ├── Academic Year (tahun ajaran)
  ├── ClassRoom (kelas)
  └── Subject (mata pelajaran)

Phase 2 — Member Core
  ├── PPDB (form publik + review admin)
  ├── Student (CRUD + dari PPDB)
  ├── Teacher (CRUD)
  └── Staff (CRUD)

Phase 3 — Akademik
  ├── Schedule (jadwal pelajaran)
  ├── Daily Attendance (presensi harian)
  ├── Subject Attendance (presensi mapel)
  ├── Assignment (tugas + submission)
  └── Grade + Report Card (nilai + rapor)

Phase 4 — Keuangan & Kartu
  ├── Billing Template + Generate billing
  ├── Payment recording
  ├── Card management
  └── Topup + Transaction

Phase 5 — Kesiswaan
  ├── Violation (pelanggaran)
  ├── Permit (perizinan)
  ├── Achievement (prestasi)
  ├── Health (kesehatan)
  └── Tahfidz

Phase 6 — Administrasi
  ├── Announcement
  ├── Inventory
  ├── Guest Book
  └── WhatsApp notification

Phase 7 — Dashboard & API
  ├── Dashboard stats + grafik
  ├── REST API v1 (untuk mobile)
  └── Notifikasi push
```

---

## ❗ Rules Yang Tidak Boleh Dilanggar

1. **UUID everywhere** — tidak ada integer ID sebagai primary key
2. **Enum, bukan string literal** — status, tipe, dll selalu pakai PHP Enum
3. **Tidak ada query di Controller/Livewire** — selalu lewat Service
4. **Tidak ada logic di Model** — hanya relasi, cast, scope
5. **Satu migration, satu tabel** — tidak boleh campur
6. **Tidak boleh ubah migration lama** — buat migration baru
7. **Blade Component untuk UI, Livewire untuk logic** — jangan campur
8. **Semua teks user-facing dalam Bahasa Indonesia** — kode dalam Bahasa Inggris
9. **Soft delete untuk data master** — student, teacher, dll tidak boleh hard delete
10. **API selalu versioned** — `/api/v1/...` dari awal