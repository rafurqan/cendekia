# 11 — Project Structure & Scalability

> **Architecture:** Clean Architecture + Service Layer
> **Tech Stack:** Laravel 11 · Livewire 3 · TailwindCSS · PostgreSQL
> **Last Updated:** 2025

---

## 📁 Directory Structure

### Root Level
```
cendekia/
├── app/                     ← Application logic
├── bootstrap/               ← Framework bootstrap
├── config/                  ← Configuration files
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── public/                  ← Assets (css, js, images)
├── resources/               ← Frontend (Blade, Livewire views)
├── routes/                  ← API & Web routes
├── storage/                 ← Logs, uploads, cache
├── tests/                   ← Unit & feature tests
├── vendor/                  ← Composer packages
├── .env.example
├── docker-compose.yml       ← Local development
├── Dockerfile               ← Production image
├── artisan
├── composer.json
└── README.md
```

---

## 📂 app/ Directory (Main Application Logic)

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── V1/
│   │   │       ├── AuthController.php
│   │   │       ├── UserController.php
│   │   │       ├── StudentController.php
│   │   │       ├── TeacherController.php
│   │   │       ├── AttendanceController.php
│   │   │       ├── GradeController.php
│   │   │       ├── BillingController.php
│   │   │       ├── CardController.php
│   │   │       └── NotificationController.php
│   │   ├── Web/
│   │   │   ├── DashboardController.php
│   │   │   ├── UserController.php
│   │   │   ├── ReportController.php
│   │   │   └── SettingsController.php
│   │   └── ApiController.php         ← Base API controller
│   │
│   ├── Livewire/                    ← Livewire components
│   │   ├── Dashboard/
│   │   │   ├── AdminDashboard.php
│   │   │   ├── TeacherDashboard.php
│   │   │   ├── StudentDashboard.php
│   │   │   └── DashboardStats.php
│   │   ├── Users/
│   │   │   ├── UserTable.php
│   │   │   ├── UserForm.php
│   │   │   └── UserModal.php
│   │   ├── Students/
│   │   │   ├── StudentTable.php
│   │   │   ├── StudentForm.php
│   │   │   └── StudentImport.php
│   │   ├── Attendance/
│   │   │   ├── AttendanceDaily.php
│   │   │   ├── AttendanceReport.php
│   │   │   └── AttendanceBulk.php
│   │   ├── Grades/
│   │   │   ├── GradeInput.php
│   │   │   └── ReportCard.php
│   │   ├── Finance/
│   │   │   ├── BillingTable.php
│   │   │   ├── TransactionTable.php
│   │   │   └── BillingReport.php
│   │   ├── Cards/
│   │   │   ├── CardTable.php
│   │   │   └── TopupForm.php
│   │   └── Admin/
│   │       ├── Settings/
│   │       │   ├── SchoolSettings.php
│   │       │   ├── NotificationSettings.php
│   │       │   └── AcademicYearSettings.php
│   │       └── Audit/
│   │           └── AuditLogTable.php
│   │
│   ├── Middleware/
│   │   ├── CheckPermission.php
│   │   ├── CheckRole.php
│   │   ├── ApiAuthenticate.php
│   │   ├── LogApiRequest.php
│   │   ├── HandleCors.php
│   │   └── TrackUserActivity.php
│   │
│   ├── Requests/                    ← Form requests & validation
│   │   ├── Auth/
│   │   │   ├── LoginRequest.php
│   │   │   ├── RefreshTokenRequest.php
│   │   │   └── RegisterRequest.php
│   │   ├── Users/
│   │   │   ├── StoreUserRequest.php
│   │   │   ├── UpdateUserRequest.php
│   │   │   └── ChangePasswordRequest.php
│   │   ├── Students/
│   │   │   ├── StoreStudentRequest.php
│   │   │   └── UpdateStudentRequest.php
│   │   └── // ... per module
│   │
│   └── Resources/                   ← API response formatting
│       ├── UserResource.php
│       ├── StudentResource.php
│       ├── AttendanceResource.php
│       └── // ... per model
│
├── Models/                          ← Eloquent models (1 file per table)
│   ├── School.php
│   ├── User.php
│   ├── Role.php
│   ├── Permission.php
│   ├── ApiToken.php
│   ├── AuditLog.php
│   ├── AcademicYear.php
│   ├── Classroom.php
│   ├── Student.php
│   ├── StudentProfile.php
│   ├── Teacher.php
│   ├── TeacherProfile.php
│   ├── Staff.php
│   ├── DailyAttendance.php
│   ├── SubjectAttendance.php
│   ├── Assignment.php
│   ├── StudentGrade.php
│   ├── Billing.php
│   ├── Transaction.php
│   ├── Card.php
│   ├── CardTransaction.php
│   ├── Announcement.php
│   ├── StudentViolation.php
│   ├── StudentAchievement.php
│   ├── Notification.php
│   ├── NotificationConfig.php
│   ├── NotificationTemplate.php
│   └── // ... per tabel
│
├── Services/                        ← Business logic (reusable)
│   ├── Auth/
│   │   ├── AuthService.php          ← Login, logout, token management
│   │   └── TokenService.php         ← Token generation, validation
│   ├── Users/
│   │   ├── UserService.php          ← CRUD, status management
│   │   └── UserImportService.php    ← Bulk user import
│   ├── Students/
│   │   ├── StudentService.php       ← Student CRUD, enrollment
│   │   ├── StudentProfileService.php
│   │   └── StudentExportService.php
│   ├── Academic/
│   │   ├── AttendanceService.php
│   │   ├── GradeService.php
│   │   ├── ReportCardService.php
│   │   └── ScheduleService.php
│   ├── Finance/
│   │   ├── BillingService.php
│   │   ├── TransactionService.php
│   │   ├── CardService.php
│   │   └── ReconciliationService.php
│   ├── Notification/
│   │   ├── NotificationService.php  ← Send email, SMS, push
│   │   ├── EmailService.php
│   │   ├── SmsService.php
│   │   └── PushService.php
│   ├── Reports/
│   │   ├── ReportService.php        ← Generate reports
│   │   ├── AttendanceReportService.php
│   │   ├── FinanceReportService.php
│   │   └── ExportService.php
│   └── Common/
│       ├── AuditService.php         ← Audit logging
│       ├── CacheService.php         ← Cache management
│       └── HelperService.php        ← General utilities
│
├── Repositories/                    ← Data access layer (optional)
│   ├── Contracts/
│   │   ├── UserRepositoryInterface.php
│   │   ├── StudentRepositoryInterface.php
│   │   └── // ...
│   ├── UserRepository.php
│   ├── StudentRepository.php
│   ├── AttendanceRepository.php
│   └── // ... per model
│
├── Jobs/                            ← Queued jobs (async tasks)
│   ├── SendNotificationJob.php
│   ├── GenerateReportJob.php
│   ├── ProcessAttendanceJob.php
│   ├── CleanupExpiredTokensJob.php
│   └── // ... per task
│
├── Events/                          ← Event listeners
│   ├── UserRegistered.php
│   ├── UserLoggedIn.php
│   ├── UserSuspended.php
│   ├── GradePublished.php
│   ├── BillingCreated.php
│   └── // ... per domain event
│
├── Listeners/
│   ├── SendRegistrationEmail.php
│   ├── LogUserActivity.php
│   ├── SendBillingNotification.php
│   └── // ...
│
├── Exceptions/
│   ├── Handler.php
│   ├── CustomException.php
│   ├── UnauthorizedException.php
│   ├── ValidationException.php
│   └── ResourceNotFoundException.php
│
├── Helpers/                         ← Helper functions
│   ├── DateHelper.php
│   ├── NumberHelper.php
│   ├── StringHelper.php
│   └── FileHelper.php
│
├── Enums/                           ← Enumerations
│   ├── UserRoleEnum.php
│   ├── UserStatusEnum.php
│   ├── AttendanceStatusEnum.php
│   ├── BillingStatusEnum.php
│   └── NotificationTypeEnum.php
│
├── Traits/                          ← Reusable traits
│   ├── HasPermissions.php
│   ├── HasAuditLog.php
│   ├── HasTimestamps.php
│   ├── SoftDeletes.php
│   └── Filterable.php
│
├── Casts/                           ← Custom Eloquent casts
│   ├── DateTimeCast.php
│   ├── Moneycast.php
│   └── JsonCast.php
│
└── Providers/
    ├── AppServiceProvider.php
    ├── AuthServiceProvider.php
    ├── EventServiceProvider.php
    └── RouteServiceProvider.php
```

---

## 📁 resources/ Directory (Frontend)

```
resources/
├── views/
│   ├── layouts/
│   │   ├── app.blade.php            ← Main layout (web)
│   │   ├── auth.blade.php           ← Auth layout
│   │   └── components/
│   │       ├── navbar.blade.php
│   │       ├── sidebar.blade.php
│   │       └── footer.blade.php
│   │
│   ├── auth/
│   │   ├── login.blade.php
│   │   ├── register.blade.php
│   │   └── forgot-password.blade.php
│   │
│   ├── dashboard/
│   │   ├── admin/
│   │   ├── teacher/
│   │   ├── student/
│   │   └── parent/
│   │
│   ├── users/
│   │   ├── index.blade.php
│   │   ├── create.blade.php
│   │   ├── edit.blade.php
│   │   └── show.blade.php
│   │
│   ├── livewire/                    ← Livewire component views
│   │   ├── dashboard/
│   │   ├── users/
│   │   ├── students/
│   │   ├── attendance/
│   │   └── // ... per module
│   │
│   └── // ... more blade files
│
├── components/                      ← Blade components
│   ├── alert.blade.php
│   ├── button.blade.php
│   ├── card.blade.php
│   ├── form-input.blade.php
│   ├── modal.blade.php
│   ├── table.blade.php
│   └── pagination.blade.php
│
└── css/
    └── app.css                      ← TailwindCSS
```

---

## 🔗 routes/ Directory

```
routes/
├── api.php                          ← API routes (v1)
│   ├── POST /api/v1/auth/login
│   ├── POST /api/v1/auth/refresh
│   ├── POST /api/v1/auth/logout
│   ├── GET /api/v1/auth/me
│   ├── // ... more API routes
│   └── // Grouped by resource (users, students, etc)
│
├── web.php                          ← Web routes (Livewire)
│   ├── GET / → dashboard
│   ├── POST /login
│   ├── GET /users → livewire component
│   ├── GET /students → livewire component
│   └── // ...
│
└── channels.php                     ← WebSocket channels (future)
```

---

## 🗄️ database/ Directory

```
database/
├── migrations/
│   ├── 2024_01_01_000001_create_schools_table.php
│   ├── 2024_01_01_000002_create_roles_table.php
│   ├── 2024_01_01_000003_create_permissions_table.php
│   ├── 2024_01_01_000004_create_users_table.php
│   ├── 2024_01_01_000005_create_api_tokens_table.php
│   ├── // ... more migrations
│   └── 2024_01_01_100000_create_indexes.php
│
├── seeders/
│   ├── DatabaseSeeder.php           ← Main seeder
│   ├── PermissionSeeder.php
│   ├── RoleSeeder.php
│   ├── UserSeeder.php
│   ├── SchoolSeeder.php
│   ├── AcademicYearSeeder.php
│   └── // ... per domain
│
└── factories/
    ├── SchoolFactory.php
    ├── UserFactory.php
    ├── StudentFactory.php
    ├── TeacherFactory.php
    ├── ClassroomFactory.php
    └── // ... per model
```

---

## 🧪 tests/ Directory

```
tests/
├── Feature/
│   ├── Auth/
│   │   ├── LoginTest.php
│   │   ├── RefreshTokenTest.php
│   │   └── LogoutTest.php
│   ├── Users/
│   │   ├── UserCrudTest.php
│   │   └── PermissionTest.php
│   ├── Students/
│   │   ├── StudentCrudTest.php
│   │   └── StudentImportTest.php
│   ├── Attendance/
│   │   └── AttendanceTest.php
│   └── // ... per module
│
└── Unit/
    ├── Services/
    │   ├── AuthServiceTest.php
    │   ├── StudentServiceTest.php
    │   └── // ...
    ├── Models/
    │   ├── UserTest.php
    │   └── // ...
    └── // ...
```

---

## 🎯 Scalability Principles

### 1. **Service Layer**
- Business logic terpisah dari controller
- Reusable across multiple controllers
- Easier to test

```php
// app/Services/Students/StudentService.php
class StudentService {
    public function store($data): Student { }
    public function update(Student $student, $data): Student { }
    public function getByClassroom($classroomId): Collection { }
}
```

### 2. **Repository Pattern** (Optional but recommended)
- Data access logic abstracted
- Easier to switch database
- Testable

```php
// app/Repositories/StudentRepository.php
class StudentRepository implements StudentRepositoryInterface {
    public function getAll(): Collection { }
    public function findById($id): ?Student { }
}
```

### 3. **Events & Listeners**
- Loose coupling
- Extensible (add new features without modifying existing code)

```php
// User registered → Send email + create profile
event(new UserRegistered($user));
```

### 4. **Jobs & Queues**
- Heavy operations run async
- Background processing
- Better UX (no waiting)

```php
// Async send emails, generate reports
SendNotificationJob::dispatch($user);
```

### 5. **Trait-Based Architecture**
- Code reuse without inheritance
- Mixins for common functionality

```php
trait HasPermissions {
    public function hasPermission($name) { }
}

class User {
    use HasPermissions;
}
```

### 6. **Enum-Driven Development**
- Type-safe, no magic strings
- Auto-completion support

```php
enum UserStatus: string {
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case SUSPENDED = 'suspended';
}

$user->status = UserStatus::ACTIVE;
```

---

## 📊 Caching Strategy

```php
// Use cache untuk data yang jarang berubah
- Permissions cache (invalidate saat permission change)
- Role cache (invalidate saat role change)
- Academic year cache (invalidate saat academic year change)
- School config cache (invalidate saat config update)

// Cache key: cache:school:{school_id}:permissions:{role_id}
```

---

## 🔄 API Versioning

```
routes/api.php

Route::prefix('v1')->middleware('api')->group(function () {
    Route::post('auth/login', AuthController@login);
    Route::post('auth/refresh', AuthController@refresh);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('users', UserController@index);
        Route::post('users', UserController@store);
        // ...
    });
});

// Future: v2 bisa punya struktur berbeda tanpa breaking existing API
Route::prefix('v2')->middleware('api')->group(function () {
    // ...
});
```

---

## 🔒 Security Best Practices

```
✅ Input validation (Form Requests)
✅ Permission checking (Middleware)
✅ Rate limiting (prevent abuse)
✅ CORS handling (cross-origin requests)
✅ HTTPS only (production)
✅ SQL injection prevention (Eloquent ORM)
✅ CSRF protection (tokens)
✅ XSS prevention (Blade escaping)
✅ Audit logging (all changes tracked)
✅ Data encryption (sensitive data)
```

---

## 📈 Performance Optimization

```
✅ Eager loading (prevent N+1 queries)
✅ Query caching (reduce DB calls)
✅ Pagination (limit result sets)
✅ Indexes (faster queries)
✅ Data compression (API responses)
✅ CDN for static assets
✅ Queue for heavy operations
✅ Database connection pooling
```

---

## 🚀 Deployment Structure

```
Production (Docker):
  ├── php-fpm container      ← Laravel app
  ├── nginx container         ← Web server
  ├── postgres container      ← Database
  ├── redis container         ← Cache + queue
  └── mailpit container       ← Local SMTP (dev only)

Development (Docker Compose):
  └── All services above + volumes for live reload
```

---

## 📋 Environment Configuration

**File:** `.env.example`

```bash
APP_NAME=Cendekia
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=cendekia
DB_USERNAME=postgres
DB_PASSWORD=secret

QUEUE_CONNECTION=redis
CACHE_DRIVER=redis

MAIL_DRIVER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
MAIL_FROM_ADDRESS=noreply@cendekia.test

SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:8000
```

---

## ✅ Development Workflow

```
1. Create feature branch: git checkout -b feature/users-rbac
2. Write tests first (TDD)
3. Implement feature
4. Run tests: ./vendor/bin/phpunit
5. Check code quality: ./vendor/bin/phpstan
6. Create pull request
7. Code review + merge
8. Deploy to staging
9. Test in staging
10. Deploy to production
```

This architecture is designed to scale from current to 10,000+ users with proper DB indexing, caching, and queue management.
