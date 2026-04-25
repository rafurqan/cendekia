# 10 — Role-Based Access Control (RBAC) & Permissions

> **Strategy:** Database-driven permissions (flexible, scalable)
> **Approach:** Role → Permissions → User Actions
> **Last Updated:** 2025

---

## 👥 User Roles

| Role | Platform | Description |
|------|----------|-------------|
| **Admin** | Web | Full system access, user management, school config |
| **Staff** | Web | Finance, member management, admin support |
| **Guru** (Teacher) | Web + Mobile | Academic management, class management, grading |
| **Siswa** (Student) | Mobile + Web | View grades, attendance, schedule, announcements |
| **Orang Tua** (Parent) | Mobile + Web | Monitor child's academic progress, payments |
| **Public** | Web (PPDB only) | Unauthenticated access for new student registration |

---

## 🔑 Permission Structure

**Permission format:** `{module}.{action}`

| Module | Actions |
|--------|---------|
| `users` | view, create, update, delete, change_password, suspend |
| `roles` | view, create, update, delete |
| `permissions` | view, manage |
| `students` | view, create, update, delete, export |
| `teachers` | view, create, update, delete |
| `staff` | view, create, update, delete |
| `parents` | view, create, update, delete |
| `ppdb` | view, review, approve, reject |
| `classes` | view, create, update, delete |
| `subjects` | view, create, update, delete |
| `schedules` | view, create, update, delete |
| `attendance` | view, create, update, view_others, export |
| `assignments` | view, create, update, delete, grade |
| `grades` | view, create, update, delete, view_others |
| `report_cards` | view, create, generate, publish |
| `billing` | view, create, update, delete, view_payments, manage_reminders |
| `transactions` | view, create, update, delete, reconcile |
| `cards` | view, create, update, manage_topup, manage_withdrawal |
| `announcements` | view, create, update, delete, publish, target_audience |
| `inventory` | view, create, update, delete, borrow, return |
| `dashboard` | view |
| `settings` | view, update, manage_config, manage_notifications |
| `reports` | view, generate, export |
| `audit_logs` | view |

---

## 📊 Permission Matrix per Role

### 1. ADMIN
**Full access semua sistem.**

| Module | Permissions |
|--------|-------------|
| users | view, create, update, delete, change_password, suspend |
| roles | view, create, update, delete |
| permissions | view, manage |
| students | view, create, update, delete, export |
| teachers | view, create, update, delete |
| staff | view, create, update, delete |
| parents | view, create, update, delete |
| ppdb | view, review, approve, reject |
| classes | view, create, update, delete |
| subjects | view, create, update, delete |
| schedules | view, create, update, delete |
| attendance | view, create, update, view_others, export |
| assignments | view, create, update, delete, grade |
| grades | view, create, update, delete, view_others |
| report_cards | view, create, generate, publish |
| billing | view, create, update, delete, view_payments, manage_reminders |
| transactions | view, create, update, delete, reconcile |
| cards | view, create, update, manage_topup, manage_withdrawal |
| announcements | view, create, update, delete, publish, target_audience |
| inventory | view, create, update, delete, borrow, return |
| dashboard | view |
| settings | view, update, manage_config, manage_notifications |
| reports | view, generate, export |
| audit_logs | view |

---

### 2. STAFF
**Administrasi, Keuangan, Anggota (tanpa user management).**

| Module | Permissions |
|--------|-------------|
| students | view, create, update, export |
| teachers | view, create, update |
| staff | view |
| parents | view, create, update |
| ppdb | view, review |
| classes | view |
| schedules | view |
| attendance | view, view_others, export |
| billing | view, create, update, view_payments, manage_reminders |
| transactions | view, create, update, reconcile |
| cards | view, manage_topup |
| announcements | view, create, update, publish |
| inventory | view, create, update, borrow, return |
| dashboard | view |
| reports | view, generate, export |

---

### 3. GURU (Teacher)
**Akademik, Presensi, Penilaian, Kesiswaan.**

| Module | Permissions |
|--------|-------------|
| students | view |
| classes | view |
| subjects | view |
| schedules | view |
| attendance | view, create, update (hanya kelas sendiri) |
| assignments | view, create, update, delete (milik sendiri), grade |
| grades | view, create, update (kelas/mata pelajaran sendiri), view_others (limited) |
| report_cards | view (kelas sendiri), generate |
| dashboard | view |
| announcements | view, create (for teachers) |
| audit_logs | view (own actions) |

**Catatan:** Teacher hanya bisa akses data kelas yang diajar.

---

### 4. SISWA (Student)
**View-only untuk academic progress, announcement.**

| Module | Permissions |
|--------|-------------|
| students | view (profil sendiri only) |
| classes | view (kelas sendiri) |
| schedules | view (jadwal sendiri) |
| attendance | view (diri sendiri) |
| assignments | view (tugas mereka) |
| grades | view (nilai mereka) |
| report_cards | view (rapor mereka) |
| billing | view (tagihan mereka) |
| cards | view (kartu mereka) |
| announcements | view |
| dashboard | view |

**Catatan:** Student hanya bisa lihat data pribadi mereka.

---

### 5. ORANG TUA (Parent)
**View-only untuk monitor anak.**

| Module | Permissions |
|--------|-------------|
| students | view (child only) |
| classes | view (kelas anak) |
| schedules | view (jadwal anak) |
| attendance | view (absensi anak) |
| assignments | view (tugas anak) |
| grades | view (nilai anak) |
| report_cards | view (rapor anak) |
| billing | view (tagihan anak) |
| cards | view (kartu anak) |
| announcements | view |
| dashboard | view |

**Catatan:** Parent hanya bisa lihat data anak mereka (relasi orang tua-siswa di profile).

---

### 6. PUBLIC
**PPDB registration only (tidak perlu login).**

| Module | Permissions |
|--------|-------------|
| ppdb | create (pendaftaran baru) |

---

## 🗄️ Seeding Permissions

**File:** `database/seeders/PermissionSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // Users
            ['name' => 'users.view', 'module' => 'users', 'action' => 'view'],
            ['name' => 'users.create', 'module' => 'users', 'action' => 'create'],
            ['name' => 'users.update', 'module' => 'users', 'action' => 'update'],
            ['name' => 'users.delete', 'module' => 'users', 'action' => 'delete'],
            ['name' => 'users.change_password', 'module' => 'users', 'action' => 'change_password'],
            ['name' => 'users.suspend', 'module' => 'users', 'action' => 'suspend'],
            
            // Students
            ['name' => 'students.view', 'module' => 'students', 'action' => 'view'],
            ['name' => 'students.create', 'module' => 'students', 'action' => 'create'],
            ['name' => 'students.update', 'module' => 'students', 'action' => 'update'],
            ['name' => 'students.delete', 'module' => 'students', 'action' => 'delete'],
            ['name' => 'students.export', 'module' => 'students', 'action' => 'export'],
            
            // Attendance
            ['name' => 'attendance.view', 'module' => 'attendance', 'action' => 'view'],
            ['name' => 'attendance.create', 'module' => 'attendance', 'action' => 'create'],
            ['name' => 'attendance.update', 'module' => 'attendance', 'action' => 'update'],
            ['name' => 'attendance.view_others', 'module' => 'attendance', 'action' => 'view_others'],
            ['name' => 'attendance.export', 'module' => 'attendance', 'action' => 'export'],
            
            // ... more permissions
        ];

        foreach ($permissions as $permission) {
            Permission::create($permission);
        }
    }
}
```

---

## 🗄️ Seeding Roles dengan Permissions

**File:** `database/seeders/RoleSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $admin = Role::create([
            'name' => 'admin',
            'display_name' => 'Administrator',
            'is_system' => true,
        ]);

        $staff = Role::create([
            'name' => 'staff',
            'display_name' => 'Staff',
            'is_system' => true,
        ]);

        $guru = Role::create([
            'name' => 'guru',
            'display_name' => 'Guru',
            'is_system' => true,
        ]);

        $siswa = Role::create([
            'name' => 'siswa',
            'display_name' => 'Siswa',
            'is_system' => true,
        ]);

        $orangTua = Role::create([
            'name' => 'orang_tua',
            'display_name' => 'Orang Tua',
            'is_system' => true,
        ]);

        // Admin: All permissions
        $allPermissions = Permission::all();
        $admin->permissions()->attach($allPermissions);

        // Staff: Subset permissions
        $staffPermissions = Permission::whereIn('name', [
            'students.view', 'students.create', 'students.update',
            'teachers.view',
            'billing.view', 'billing.create', 'billing.update',
            // ... more
        ])->get();
        $staff->permissions()->attach($staffPermissions);

        // Guru: Academic + attendance permissions
        // Siswa: View-only permissions
        // Orang Tua: Limited view permissions
        
        // ... more role assignments
    }
}
```

---

## 🔒 Middleware Authorization

**File:** `app/Http/Middleware/CheckPermission.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permission)
    {
        if (!$request->user() || !$request->user()->hasPermission($permission)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
```

**Usage dalam routes:**
```php
Route::get('/users', UserController::class)
    ->middleware('auth:sanctum', 'permission:users.view');

Route::post('/students', StudentController::class)
    ->middleware('auth:sanctum', 'permission:students.create');
```

---

## 🔐 User Model Permission Methods

**File:** `app/Models/User.php`

```php
public function hasPermission($permission)
{
    return $this->role->permissions()
        ->where('name', $permission)
        ->exists();
}

public function hasAnyPermission($permissions)
{
    return $this->role->permissions()
        ->whereIn('name', $permissions)
        ->exists();
}

public function getAllPermissions()
{
    return $this->role->permissions()->pluck('name');
}

public function canAccess($resource, $action)
{
    return $this->hasPermission("{$resource}.{$action}");
}
```

---

## 🎯 Gate & Policy (Advanced)

Untuk complex authorization logic, gunakan **Gate** (global) atau **Policy** (per model).

**File:** `app/Providers/AuthServiceProvider.php`

```php
use Illuminate\Support\Facades\Gate;

public function boot()
{
    Gate::define('view-report', function (User $user) {
        return $user->hasPermission('reports.view');
    });

    Gate::define('edit-student', function (User $user, Student $student) {
        // Guru hanya bisa edit siswa di kelas mereka
        if ($user->role->name === 'guru') {
            return $user->classroom_id === $student->classroom_id;
        }
        return $user->hasPermission('students.update');
    });
}
```

**Usage di controller:**
```php
$this->authorize('edit-student', $student);
```

---

## 📋 Data Isolation (Row-Level Security)

Saat query data, perlu filter berdasarkan role:

### Guru - Query Students
```php
// Guru hanya bisa lihat siswa di kelasnya
$students = Student::whereHas('classroom', function ($q) {
    $q->where('homeroom_teacher_id', auth()->user()->id);
})->get();
```

### Student - Query Own Data
```php
// Student hanya bisa lihat data mereka sendiri
$profile = StudentProfile::where('user_id', auth()->user()->id)->first();
```

### Parent - Query Child Data
```php
// Parent hanya bisa lihat anak mereka
$child = Student::whereHas('parents', function ($q) {
    $q->where('parent_id', auth()->user()->id);
})->first();
```

---

## 🧪 Testing Permissions

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;

class PermissionTest extends TestCase
{
    public function test_admin_can_view_users()
    {
        $admin = User::factory()->create(['role_id' => Role::where('name', 'admin')->first()]);
        
        $response = $this->actingAs($admin)
            ->getJson('/api/v1/users');
        
        $response->assertStatus(200);
    }

    public function test_student_cannot_view_users()
    {
        $student = User::factory()->create(['role_id' => Role::where('name', 'siswa')->first()]);
        
        $response = $this->actingAs($student)
            ->getJson('/api/v1/users');
        
        $response->assertStatus(403);
    }
}
```

---

## 📊 Dynamic Role Creation (Future)

Admin bisa create custom roles dengan permission subset:

```php
// POST /api/v1/roles
{
    "name": "guru_bk",
    "display_name": "Guru BK",
    "permissions": [
        "students.view",
        "students.update",
        "attendance.view",
        "dashboard.view"
    ]
}
```

Ini untuk flexibility ke depan tanpa perlu code change.
