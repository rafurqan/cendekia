# ARCHITECTURE OVERVIEW & QUICK REFERENCE

---

## 🎯 System Architecture Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                        CENDEKIA SYSTEM                          │
│                 School Management Dashboard                     │
└─────────────────────────────────────────────────────────────────┘

                     ┌─────────────────────┐
                     │  Frontend Layer     │
                     ├─────────────────────┤
                     │ Web (Livewire/      │
                     │ TailwindCSS)        │
                     │                     │
                     │ Mobile (Flutter/    │
                     │ React Native)       │
                     └──────────┬──────────┘
                                │
                     ┌──────────▼──────────┐
                     │  API Gateway        │
                     │ (Sanctum Auth)      │
                     │ (Rate Limiting)     │
                     │ (CORS)              │
                     └──────────┬──────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
    ┌───▼─────┐     ┌──────────▼──────┐     ┌─────────▼───┐
    │  HTTP   │     │  API Routes     │     │  Middleware │
    │ Routes  │     │  (v1/api)       │     │  Layer      │
    │ (Web)   │     │                 │     │             │
    └─────────┘     └──────────┬──────┘     └─────────────┘
                                │
        ┌───────────────────────┼───────────────────────┐
        │                       │                       │
    ┌───▼──────────┐   ┌────────▼────────┐   ┌────────▼──────┐
    │ Controllers  │   │ Livewire        │   │ API           │
    │ (Web)        │   │ Components      │   │ Controllers   │
    │              │   │ (Web UI)        │   │               │
    └──────┬───────┘   └────────┬────────┘   └────────┬──────┘
           │                    │                    │
        ┌──▼────────────────────▼────────────────────▼──┐
        │            Service Layer                      │
        ├────────────────────────────────────────────────┤
        │ AuthService      StudentService               │
        │ UserService      TeacherService               │
        │ TokenService     AttendanceService            │
        │ NotificationService  GradeService             │
        │ BillingService   CardService                  │
        │ AuditService     ReportService                │
        │ CacheService     ExportService                │
        └──────────┬───────────────────────────────────┘
                   │
        ┌──────────▼────────────────────────────┐
        │      Repository Layer (Optional)      │
        │                                       │
        │ UserRepository   StudentRepository    │
        │ AttendanceRepo   GradeRepository      │
        │ BillingRepository  CardRepository     │
        └──────────┬────────────────────────────┘
                   │
        ┌──────────▼────────────────────────────┐
        │        Model Layer (Eloquent)         │
        │                                       │
        │ User    Student   Teacher             │
        │ Role    Permission  ApiToken          │
        │ School  Classroom   Subject           │
        │ Attendance Grade Billing              │
        │ Card    Notification AuditLog         │
        │ (40+ models)                          │
        └──────────┬────────────────────────────┘
                   │
        ┌──────────▼────────────────────────────┐
        │       Database Layer                  │
        │                                       │
        │ PostgreSQL (13+ core tables)          │
        │ - schools                             │
        │ - users, roles, permissions           │
        │ - academic_years, classrooms          │
        │ - students, teachers, staff           │
        │ - attendance, grades, billing         │
        │ - notifications, audit_logs           │
        │ - (50+ tables total)                  │
        └────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────────┐
│              Supporting Systems                              │
├─────────────────────────────────────────────────────────────┤
│ • Job Queue (Redis) - async email, reports, cleanup        │
│ • Cache (Redis) - permissions, settings, configs           │
│ • Email Service (SMTP) - notifications                     │
│ • File Storage - avatars, documents, exports               │
│ • Monitoring & Logging - audit trails, error logs          │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔐 Authentication & Authorization Flow

```
┌──────────────────────────────────────────────┐
│ User Wants to Access Protected Resource      │
└────────────────┬─────────────────────────────┘
                 │
        ┌────────▼────────┐
        │ Send Request    │
        │ + Access Token  │
        │ (in header)     │
        └────────┬────────┘
                 │
        ┌────────▼──────────────────┐
        │ ApiAuthenticate Middleware│
        │ Validate token format     │
        │ Check token not expired   │
        │ Check token not revoked   │
        └────────┬──────────────────┘
                 │
        ┌────────▼──────────────────┐
        │ Load User & Role          │
        │ from token_hash           │
        └────────┬──────────────────┘
                 │
        ┌────────▼──────────────────┐
        │ CheckPermission           │
        │ Middleware                │
        │ Check permission exists   │
        │ in role_permissions       │
        └────────┬──────────────────┘
                 │
        ┌────────▼──────────────────┐
        │ Resource-Level Access     │
        │ (Data Isolation)          │
        │ Guru: own class only      │
        │ Student: own data only    │
        │ Parent: child data only   │
        └────────┬──────────────────┘
                 │
        ┌────────▼──────────────────┐
        │ ✅ Access Granted         │
        │ Execute controller logic  │
        │ + Audit log this action   │
        └──────────────────────────┘

If Token Expired:
        │
        └─→ Return 401 Unauthorized
            │
            ├─→ Client calls /refresh endpoint
            │   POST /api/v1/auth/refresh
            │   { "refresh_token": "..." }
            │
            ├─→ Server validates refresh token
            │   (not expired, not revoked)
            │
            ├─→ Generate new access token
            │   (same 2-hour expiry)
            │
            └─→ Return new access token
                Client retries with new token
```

---

## 📊 Role & Permission Hierarchy

```
┌────────────────────────────────────────────────┐
│              Permission Matrix                  │
├────────────────────────────────────────────────┤
│                                                │
│ Admin (6 roles)                                │
│ ├─ users.view, users.create, users.delete, etc│
│ ├─ students.view, students.create, etc        │
│ └─ (ALL permissions)                          │
│                                                │
│ Staff (20+ permissions)                        │
│ ├─ students.view, students.create             │
│ ├─ billing.view, billing.create               │
│ ├─ cards.view, cards.manage_topup             │
│ └─ attendance.view, attendance.export         │
│                                                │
│ Guru (15+ permissions)                        │
│ ├─ attendance.view, attendance.create         │
│ ├─ grades.view, grades.create (own class)    │
│ ├─ assignments.view, assignments.grade       │
│ └─ (limited to own data)                      │
│                                                │
│ Siswa (8+ permissions)                        │
│ ├─ attendance.view (own)                      │
│ ├─ grades.view (own)                          │
│ ├─ assignments.view (own)                     │
│ └─ (view-only own data)                       │
│                                                │
│ Orang Tua (8+ permissions)                    │
│ ├─ attendance.view (child)                    │
│ ├─ grades.view (child)                        │
│ └─ (view-only child data)                     │
│                                                │
│ Public (1 permission)                         │
│ └─ ppdb.create (new registration)            │
│                                                │
└────────────────────────────────────────────────┘

How it works:
  User has Role
    │
    ├─→ Role has Permissions (many-to-many)
    │
    ├─→ For each request:
    │   ├─→ Check permission exists for this action
    │   └─→ If yes → Allow
    │       If no → Deny (403 Forbidden)
    │
    └─→ Data Isolation Layer:
        ├─→ Guru: WHERE homeroom_teacher_id = user_id
        ├─→ Student: WHERE student_id = user_id
        └─→ Parent: WHERE parent_id = user_id (via student)
```

---

## 🎯 API Request Lifecycle

```
1. REQUEST ARRIVES
   POST /api/v1/users
   Authorization: Bearer {access_token}
   Content-Type: application/json
   { "email": "new@user.com", ... }
         │
         ▼
2. ROUTING
   Matches route prefix /api/v1
   Routes to UserController@store
         │
         ▼
3. MIDDLEWARE
   ├─ ApiAuthenticate: Validate token
   ├─ ThrottleRequests: Rate limiting (60/min)
   ├─ CheckPermission: users.create permission
   ├─ TrackUserActivity: Log this request
   └─ HandleCors: Check CORS allowed origins
         │
         ▼
4. FORM VALIDATION
   StoreUserRequest validates:
   ├─ email required, unique, valid format
   ├─ first_name required, max 100
   ├─ role_id required, exists in roles table
   ├─ password required, min 8, confirmed
   └─ (etc)
         │
         ▼
5. SERVICE LAYER
   UserService::store($validated_data)
   ├─ Hash password with Bcrypt
   ├─ Generate user record
   ├─ Create audit log entry
   └─ Trigger UserCreated event
         │
         ▼
6. EVENT LISTENER
   SendWelcomeEmail listener:
   ├─ Dispatch SendEmailJob to queue
   ├─ Job queued in Redis
   └─ Background worker picks up job
         │
         ▼
7. RESPONSE
   Return UserResource (JSON)
   {
     "id": "uuid",
     "email": "new@user.com",
     "first_name": "John",
     "role": "admin",
     "permissions": [...]
   }
   HTTP Status 201 Created
         │
         ▼
8. BACKGROUND
   ├─ SendEmailJob executes
   ├─ Load email template
   ├─ Send via configured SMTP
   ├─ Log notification in DB
   └─ Retry 3x if failed
```

---

## 🔄 Token Flow (Refresh Logic)

```
TIME 0:00
├─ User login
├─ Get access_token (expires 2:00)
├─ Get refresh_token (expires 30 days)
└─ Store both in localStorage

TIME 1:59
├─ User still using app
├─ API calls work (token still valid)
└─ Update token.last_used_at = NOW

TIME 2:00 — ACCESS TOKEN EXPIRES
├─ User tries to GET /api/v1/students
├─ Middleware checks token → EXPIRED
├─ Return 401 Unauthorized
├─ Client auto-refreshes (interceptor)
│  POST /api/v1/auth/refresh
│  { "refresh_token": "..." }
├─ Server validates refresh token
│  ├─ Check not expired
│  ├─ Check not revoked
│  ├─ Check last_used_at > 30 days ago
│  └─ ✅ Valid
├─ Generate NEW access_token (expires 4:00)
├─ Update token.last_used_at = NOW
├─ Return new access_token to client
└─ Client retries original request → SUCCESS

TIME 4:00 — NEW ACCESS TOKEN EXPIRES
├─ Repeat refresh cycle
├─ Continuous seamless access for user
└─ User never manually logs out (unless inactive)

TIME 30 DAYS LATER — REFRESH TOKEN EXPIRES
├─ User tries refresh
├─ Refresh token already expired
├─ Return 401 + 'Token Expired'
├─ Client clears localStorage
├─ Redirect to login
└─ User must login again

OR: IF INACTIVITY > 30 DAYS
├─ Background job checks:
│  IF last_used_at < NOW - 30 days
│    └─ Mark token as revoked
├─ Next refresh attempt
├─ Refresh token revoked → 401
├─ Force user login again
└─ User experience: seamless until inactive
```

---

## 📧 Email Notification Flow

```
EVENT TRIGGERED
├─ UserRegistered event
├─ BillingCreated event
├─ GradePublished event
└─ (any domain event)
         │
         ▼
LISTENER DISPATCHES JOB
├─ SendEmailJob::dispatch()
├─ Job pushed to Redis queue
└─ Returns immediately (async)
         │
         ▼
QUEUE WORKER PICKS UP JOB
├─ Load job from Redis
├─ Execute SendEmailJob::handle()
└─ Call EmailService
         │
         ▼
EMAIL SERVICE
├─ Load NotificationConfig
│  (SMTP host, port, user, password)
├─ Decrypt password
├─ Load NotificationTemplate
│  (subject, body, variables)
├─ Replace variables in template
│  {user_name} → "John Doe"
│  {activation_link} → "https://..."
├─ Setup SMTP connection
├─ Send email via PHPMailer
└─ Update token.last_used_at = NOW
         │
         ▼
SUCCESS / FAILURE
├─ Success:
│  ├─ Log in notifications table
│  │  status: 'sent'
│  └─ Mark as sent_at = NOW
│
└─ Failure:
   ├─ Log in notifications table
   │  status: 'failed'
   │  failed_reason: 'Connection timeout'
   ├─ Increment retry_count
   ├─ If retry_count < 3
   │  └─ Re-dispatch job with delay
   └─ If retry_count >= 3
      └─ Mark as failed (manual review needed)
```

---

## 🗄️ Data Model Relationships

```
SCHOOLS (Multi-tenant root)
  │
  ├─ Users (many)
  │  ├─ has_one: ApiToken
  │  ├─ has_one: UserProfile
  │  └─ belongs_to: Role
  │
  ├─ Roles (many)
  │  └─ has_many_through: Permissions
  │
  ├─ Permissions (many)
  │  └─ has_many_through: Roles
  │
  ├─ AcademicYears (many, only 1 active)
  │  └─ has_many: Classrooms
  │
  └─ Classrooms
     ├─ has_many: Students
     ├─ has_one: Teacher (homeroom_teacher)
     └─ has_many: Schedules

STUDENTS (User profile)
  ├─ belongs_to: User
  ├─ belongs_to: Classroom
  ├─ has_many: DailyAttendances
  ├─ has_many: Grades
  ├─ has_many: Billings
  ├─ has_one: Card
  ├─ has_many: CardTransactions
  └─ has_many: StudentViolations

TEACHERS (User profile)
  ├─ belongs_to: User
  ├─ has_many: Classrooms (as homeroom_teacher)
  ├─ has_many: Schedules
  ├─ has_many: Assignments
  └─ has_many: Grades (entered_by)

SCHEDULES
  ├─ belongs_to: Classroom
  ├─ belongs_to: Teacher
  ├─ belongs_to: Subject
  └─ has_many: Attendances

GRADES
  ├─ belongs_to: Student
  ├─ belongs_to: Subject
  ├─ belongs_to: Teacher
  └─ belongs_to: Classroom

BILLING
  ├─ belongs_to: Student
  ├─ belongs_to: BillingTemplate
  └─ has_many: Transactions

CARDS
  ├─ belongs_to: Student
  └─ has_many: CardTransactions

NOTIFICATIONS
  ├─ belongs_to: User
  ├─ belongs_to: NotificationTemplate
  └─ has_one: NotificationConfig

AUDIT_LOGS
  ├─ belongs_to: User
  └─ belongs_to: School
```

---

## 🚀 Deployment Architecture (Production)

```
┌─────────────────────────────────────────────────────┐
│              PRODUCTION ENVIRONMENT                  │
│                                                     │
│  ┌──────────────────────────────────────────────┐  │
│  │  Nginx Ingress Controller / Load Balancer    │  │
│  │  (Handle HTTPS, routing, rate limiting)      │  │
│  └────────────┬─────────────────────────────────┘  │
│               │                                     │
│  ┌────────────▼─────────────────────────────────┐  │
│  │  Laravel App Container (PHP-FPM + Nginx)    │  │
│  │  ├─ Multiple replicas (horizontal scaling)  │  │
│  │  ├─ Health checks                           │  │
│  │  ├─ Auto-restart on failure                 │  │
│  │  └─ Resource limits (CPU, Memory)           │  │
│  └────────────┬─────────────────────────────────┘  │
│               │                                     │
│       ┌───────┴────────┬──────────────┐            │
│       │                │              │            │
│  ┌────▼───┐   ┌───────▼──┐   ┌──────▼──┐         │
│  │PostgrSQL│   │  Redis   │   │  Minio  │         │
│  │Database │   │  Cache & │   │  File   │         │
│  │(Replicated)│  Queue    │   │ Storage │         │
│  │(Backups)│   └──────────┘   └─────────┘         │
│  └─────────┘                                       │
│                                                     │
│  ┌──────────────────────────────────────────────┐  │
│  │  Queue Worker (Laravel Horizon)              │  │
│  │  ├─ Process async jobs                       │  │
│  │  ├─ Send emails                              │  │
│  │  ├─ Generate reports                         │  │
│  │  └─ Cleanup tasks                            │  │
│  └──────────────────────────────────────────────┘  │
│                                                     │
│  ┌──────────────────────────────────────────────┐  │
│  │  Cron Jobs / Scheduler                       │  │
│  │  ├─ Cleanup expired tokens (daily)           │  │
│  │  ├─ Mark overdue billings (daily)            │  │
│  │  ├─ Generate reports (weekly)                │  │
│  │  └─ Database backups (daily)                 │  │
│  └──────────────────────────────────────────────┘  │
│                                                     │
│  ┌──────────────────────────────────────────────┐  │
│  │  Monitoring & Logging                        │  │
│  │  ├─ Prometheus metrics                       │  │
│  │  ├─ ELK Stack (logs)                         │  │
│  │  ├─ Error tracking (Sentry)                  │  │
│  │  └─ Uptime monitoring                        │  │
│  └──────────────────────────────────────────────┘  │
│                                                     │
│  ┌──────────────────────────────────────────────┐  │
│  │  CI/CD Pipeline                              │  │
│  │  ├─ Run tests on PR                          │  │
│  │  ├─ Code quality checks                      │  │
│  │  ├─ Security scanning                        │  │
│  │  ├─ Build Docker image                       │  │
│  │  ├─ Push to registry                         │  │
│  │  └─ Deploy to staging / production           │  │
│  └──────────────────────────────────────────────┘  │
│                                                     │
└─────────────────────────────────────────────────────┘
```

---

## 📋 Quick Reference Commands

```bash
# Setup
docker-compose up                    # Start dev environment
php artisan migrate                  # Run migrations
php artisan seed                     # Seed data
php artisan serve                    # Start dev server

# Development
php artisan make:model Student -m    # Create model + migration
php artisan make:controller UserController --api  # API controller
php artisan make:request StoreUserRequest         # Form request
php artisan make:job SendEmailJob                 # Job
php artisan make:livewire Dashboard/Stats         # Livewire component

# Testing
./vendor/bin/phpunit                 # Run all tests
./vendor/bin/phpunit tests/Feature   # Run feature tests
./vendor/bin/phpstan analyse         # Code analysis

# Database
php artisan migrate:rollback         # Undo last migration
php artisan migrate:fresh --seed     # Fresh DB + seed
php artisan tinker                   # PHP interactive shell

# Queue
php artisan queue:work               # Start queue worker
php artisan queue:failed             # List failed jobs
php artisan queue:retry              # Retry failed jobs

# Cache
php artisan cache:clear              # Clear cache
php artisan route:cache              # Cache routes
php artisan config:cache             # Cache config
```

---

## ✅ Pre-Implementation Checklist

- [ ] Read all 13 documentation files
- [ ] Understand authentication flow
- [ ] Understand RBAC system
- [ ] Review database schema
- [ ] Setup Docker environment
- [ ] Create Laravel project
- [ ] Setup PostgreSQL
- [ ] Configure environment variables
- [ ] Create initial migrations
- [ ] Seed roles & permissions
- [ ] Test authentication endpoints
- [ ] Ready for Phase 1 development!

---

This architecture ensures scalability, security, maintainability, and performance for a school management system supporting 10,000+ users.
