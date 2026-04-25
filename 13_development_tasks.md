# 13 — Development Tasks & Roadmap

> **Project:** Cendekia School Dashboard
> **Stack:** Laravel 11 · Livewire 3 · PostgreSQL · Sanctum
> **Last Updated:** 2025

---

## 📊 Development Roadmap

### Phase 1: CORE FOUNDATION (Week 1-2)
- ✅ Project setup & structure
- ✅ Database schema & migrations
- ✅ Authentication system (Login, Token, Refresh)
- ✅ RBAC & Permission system
- ✅ User management (CRUD)

### Phase 2: MEMBER MANAGEMENT (Week 3-4)
- ✅ Student management
- ✅ Teacher management
- ✅ Staff management
- ✅ Parent/Guardian management
- ✅ PPDB (New student registration)

### Phase 3: ACADEMIC CORE (Week 5-7)
- ✅ Class & Subject setup
- ✅ Academic calendar
- ✅ Class scheduling
- ✅ Teacher-Class assignment
- ✅ Student-Class enrollment

### Phase 4: ACADEMIC OPERATIONS (Week 8-10)
- ✅ Daily attendance
- ✅ Subject attendance
- ✅ Assignment management
- ✅ Grade input & management
- ✅ Report card generation

### Phase 5: FINANCIAL SYSTEM (Week 11-13)
- ✅ Billing templates & management
- ✅ Transaction tracking
- ✅ Cashbox management
- ✅ Student card system (e-money)
- ✅ Top-up & withdrawal

### Phase 6: ADMINISTRATIVE & FEATURES (Week 14-16)
- ✅ Announcements
- ✅ Inventory management
- ✅ Guest book
- ✅ Student violations & achievements
- ✅ Health & permit management

### Phase 7: NOTIFICATIONS & DASHBOARD (Week 17-18)
- ✅ Email notification system
- ✅ Notification templates
- ✅ Admin dashboard
- ✅ Teacher dashboard
- ✅ Student/Parent dashboard

### Phase 8: QUALITY & DEPLOYMENT (Week 19-20)
- ✅ Testing (unit & feature)
- ✅ Performance optimization
- ✅ Security audit
- ✅ Documentation
- ✅ Docker setup
- ✅ Deployment

---

## 🎯 Phase 1: Core Foundation Tasks

### Task 1.1: Project Setup & Environment
**Duration:** 2 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Initialize Laravel 11 project
- [ ] Setup PostgreSQL database
- [ ] Configure .env files
- [ ] Setup Docker environment (dev)
- [ ] Git repository setup
- [ ] Base project structure

**Dependencies:** None  
**Deliverables:**
- Working Laravel dev environment
- Docker compose for local development

---

### Task 1.2: Database Schema & Migrations
**Duration:** 2 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create schools migration
- [ ] Create roles migration
- [ ] Create permissions migration
- [ ] Create role_permissions pivot
- [ ] Create users migration
- [ ] Create api_tokens migration
- [ ] Create audit_logs migration
- [ ] Create academic_years migration
- [ ] Create classrooms migration
- [ ] Create user_profiles migration
- [ ] Create notification configs
- [ ] Add indexes for performance
- [ ] Setup database seeders

**Dependencies:** Task 1.1  
**Deliverables:**
- All migrations ready
- Seed scripts for dev/test data

---

### Task 1.3: Authentication System
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Setup Sanctum
- [ ] Create AuthService with login logic
- [ ] Create TokenService for token generation
- [ ] Implement access token generation (2 hours)
- [ ] Implement refresh token generation (30 days)
- [ ] Create token validation logic
- [ ] Implement inactivity timeout (30 days)
- [ ] Create refresh token endpoint
- [ ] Create logout endpoint
- [ ] Create GET /me endpoint
- [ ] Rate limiting for login attempts
- [ ] Handle token expiration
- [ ] Write unit tests for auth service

**Dependencies:** Task 1.2  
**Deliverables:**
- POST /api/v1/auth/login
- POST /api/v1/auth/refresh
- POST /api/v1/auth/logout
- GET /api/v1/auth/me
- Comprehensive auth tests

---

### Task 1.4: RBAC & Permission System
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Permission seeder (20+ permissions)
- [ ] Create Role seeder (6 roles)
- [ ] Assign permissions to Admin role (all)
- [ ] Assign permissions to Staff role (subset)
- [ ] Assign permissions to Guru role (subset)
- [ ] Assign permissions to Siswa role (limited)
- [ ] Assign permissions to OrangTua role (limited)
- [ ] Create CheckPermission middleware
- [ ] Create permission traits (User model)
- [ ] Implement hasPermission() method
- [ ] Implement hasAnyPermission() method
- [ ] Write permission tests
- [ ] Document permission matrix

**Dependencies:** Task 1.2  
**Deliverables:**
- Permission & Role seeded
- Permission middleware working
- Permission checking methods on User model
- Tests for permission system

---

### Task 1.5: User Management (API)
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create UserService for CRUD operations
- [ ] Create User factory & seeder
- [ ] Create StoreUserRequest (validation)
- [ ] Create UpdateUserRequest (validation)
- [ ] Implement POST /api/v1/users (create)
- [ ] Implement GET /api/v1/users (list with pagination)
- [ ] Implement GET /api/v1/users/{id} (show)
- [ ] Implement PATCH /api/v1/users/{id} (update)
- [ ] Implement DELETE /api/v1/users/{id} (soft delete)
- [ ] Implement status management (active/inactive/suspended)
- [ ] Create UserResource for API responses
- [ ] Add permission checks (users.view, users.create, etc)
- [ ] Write CRUD tests
- [ ] Add audit logging for user changes

**Dependencies:** Task 1.3, Task 1.4  
**Deliverables:**
- User CRUD API endpoints
- User management tests
- Audit logs for user actions

---

### Task 1.6: School Configuration
**Duration:** 1 day  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create School seeder
- [ ] Create school settings table/model
- [ ] Implement GET /api/v1/school (current school info)
- [ ] Implement PATCH /api/v1/school (update school info)
- [ ] Cache school settings

**Dependencies:** Task 1.2  
**Deliverables:**
- School API endpoints
- Settings cached

---

### Task 1.7: Documentation & Setup Guide
**Duration:** 1 day  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Write setup instructions (README.md)
- [ ] Document API endpoints
- [ ] Create API authentication guide
- [ ] Document permission matrix
- [ ] Create development workflow guide

**Dependencies:** All Phase 1 tasks  
**Deliverables:**
- README with setup instructions
- API documentation (Swagger/Postman)
- Developer guide

---

## 🎯 Phase 2: Member Management Tasks

### Task 2.1: Student Management
**Duration:** 4 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Student & StudentProfile models
- [ ] Create student migration & profile migration
- [ ] Create StudentService
- [ ] Create StudentFactory
- [ ] Create StoreStudentRequest validation
- [ ] Implement POST /api/v1/students (create)
- [ ] Implement GET /api/v1/students (list with filters)
- [ ] Implement GET /api/v1/students/{id} (show)
- [ ] Implement PATCH /api/v1/students/{id} (update)
- [ ] Implement DELETE /api/v1/students/{id}
- [ ] Implement student status changes
- [ ] Create StudentResource
- [ ] Add search & filtering (by class, status, etc)
- [ ] Export to Excel
- [ ] Audit logging
- [ ] Tests

**Dependencies:** Task 1.5  
**Deliverables:**
- Student CRUD API
- Student Livewire components (table, form)

---

### Task 2.2: Teacher Management
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Teacher & TeacherProfile models
- [ ] Create migrations
- [ ] Create TeacherService
- [ ] CRUD API endpoints
- [ ] Teacher Livewire components
- [ ] Status management (active/inactive)
- [ ] Tests

**Dependencies:** Task 1.5  
**Deliverables:**
- Teacher CRUD API
- Teacher management UI

---

### Task 2.3: Staff Management
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Staff & StaffProfile models
- [ ] Create CRUD endpoints
- [ ] Create Livewire components
- [ ] Tests

**Dependencies:** Task 1.5  
**Deliverables:**
- Staff CRUD API

---

### Task 2.4: Parent/Guardian Management
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Parent model with relationships to Student
- [ ] Create CRUD endpoints
- [ ] Parent-Student relationship management
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Parent management API

---

### Task 2.5: PPDB (New Student Registration)
**Duration:** 4 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create PpdbRegistration model
- [ ] Create migration
- [ ] Create public form (no auth required)
- [ ] Implement POST /api/v1/ppdb/register (public)
- [ ] Generate registration number (auto-format)
- [ ] Admin review endpoint (GET /api/v1/ppdb)
- [ ] Implement PATCH /api/v1/ppdb/{id}/approve
- [ ] Implement PATCH /api/v1/ppdb/{id}/reject
- [ ] Auto-create Student & User on approve
- [ ] Send notification email on approve/reject
- [ ] Duplicate check (email/phone per year)
- [ ] Tests
- [ ] Livewire PPDB review interface

**Dependencies:** Task 2.1, Task 1.3  
**Deliverables:**
- Public PPDB registration form
- Admin PPDB review interface
- Auto-student enrollment on approval

---

## 🎯 Phase 3: Academic Core Tasks

### Task 3.1: Academic Year & Calendar
**Duration:** 2 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create academic year CRUD
- [ ] Academic calendar (semester dates, holidays)
- [ ] Set active academic year
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 1.2  
**Deliverables:**
- Academic year management API

---

### Task 3.2: Classroom & Subject Setup
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Classroom model
- [ ] Create Subject model
- [ ] Create Classroom CRUD
- [ ] Create Subject CRUD
- [ ] Assign homeroom teacher to classroom
- [ ] Assign subjects to classroom
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 3.1, Task 2.2  
**Deliverables:**
- Class & subject management API

---

### Task 3.3: Schedule Management
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Schedule model
- [ ] Create schedule CRUD
- [ ] Assign teacher to schedule
- [ ] Assign subject & classroom to schedule
- [ ] Handle time conflicts
- [ ] Export schedule
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 3.2, Task 2.2  
**Deliverables:**
- Schedule management API

---

### Task 3.4: Student Class Enrollment
**Duration:** 2 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create classroom enrollment relationship
- [ ] Bulk enroll students to class
- [ ] Manage enrollment status
- [ ] Handle student transfers
- [ ] Tests

**Dependencies:** Task 3.2, Task 2.1  
**Deliverables:**
- Student enrollment system

---

## 🎯 Phase 4: Academic Operations Tasks

### Task 4.1: Daily Attendance
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create DailyAttendance model
- [ ] Create attendance CRUD
- [ ] Bulk attendance input (per class)
- [ ] Status options: Present, Sick, Absent, Excused
- [ ] Export attendance report
- [ ] Livewire attendance component
- [ ] Mobile API for attendance (student view only)
- [ ] Tests

**Dependencies:** Task 3.4, Task 2.2  
**Deliverables:**
- Daily attendance API & UI

---

### Task 4.2: Subject Attendance
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create SubjectAttendance model
- [ ] Subject attendance per teacher
- [ ] Integration with daily attendance
- [ ] Tests

**Dependencies:** Task 4.1, Task 2.2  
**Deliverables:**
- Subject attendance tracking

---

### Task 4.3: Assignment Management
**Duration:** 3 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Assignment model
- [ ] Create AssignmentSubmission model
- [ ] Teacher creates assignments
- [ ] Student submits assignments
- [ ] Teacher grades submissions
- [ ] Student views grades
- [ ] Notification on new assignment
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 3.4, Task 2.2  
**Deliverables:**
- Assignment & grading system

---

### Task 4.4: Grade Management
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create StudentGrade model
- [ ] Teacher input grades (per subject, per student)
- [ ] Bulk grade input interface
- [ ] Grade calculation (average, weighted)
- [ ] Student views own grades
- [ ] Parent views child grades
- [ ] Export grades
- [ ] Livewire grade input component
- [ ] Tests

**Dependencies:** Task 3.4, Task 2.2  
**Deliverables:**
- Grade management & input system

---

### Task 4.5: Report Card Generation
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create ReportCard model
- [ ] Calculate grade aggregates (per semester, per year)
- [ ] Generate report card (PDF)
- [ ] Publish report card (make visible to student/parent)
- [ ] Export report card
- [ ] Livewire report card view
- [ ] Tests

**Dependencies:** Task 4.4  
**Deliverables:**
- Report card generation & distribution

---

## 🎯 Phase 5: Financial System Tasks

### Task 5.1: Billing Management
**Duration:** 4 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create BillingTemplate model
- [ ] Create StudentBilling model
- [ ] Create billing templates (SPP, building fee, etc)
- [ ] Generate billing for students (bulk/individual)
- [ ] Manual billing adjustment (discount, waive)
- [ ] Auto-mark overdue (if past due date)
- [ ] Export billing report
- [ ] Notification for new billing
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Billing template & generation system

---

### Task 5.2: Transaction Tracking
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create Transaction model
- [ ] Record payment (cash, transfer)
- [ ] Link payment to billing
- [ ] Mark billing as paid
- [ ] Handle partial payments
- [ ] Export transaction report
- [ ] Tests

**Dependencies:** Task 5.1  
**Deliverables:**
- Payment recording system

---

### Task 5.3: Cashbox Management
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Cashbox model (cash register)
- [ ] Daily cashbox opening/closing
- [ ] Reconciliation with transactions
- [ ] Tests

**Dependencies:** Task 5.2  
**Deliverables:**
- Cashbox management

---

### Task 5.4: Student Card System (E-Money)
**Duration:** 4 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Card model
- [ ] Create CardTopup model
- [ ] Create CardTransaction model
- [ ] Card generation (assign to student)
- [ ] Top-up functionality (balance increase)
- [ ] Card transaction logging
- [ ] Daily limit management
- [ ] Lost card blocking
- [ ] Export card report
- [ ] Mobile API for card balance
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Student card system

---

### Task 5.5: Student Savings
**Duration:** 2 days  
**Priority:** 🟡 MEDIUM  
**Subtasks:**
- [ ] Create StudentSaving model
- [ ] Savings deposit/withdrawal
- [ ] Interest calculation
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Student savings tracking

---

## 🎯 Phase 6: Administrative & Features Tasks

### Task 6.1: Announcements
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create Announcement model
- [ ] Create announcement CRUD
- [ ] Target audience (all, role, class, individual)
- [ ] Publish/unpublish
- [ ] Pinned announcements
- [ ] Expiry date
- [ ] Livewire component
- [ ] Mobile API
- [ ] Tests

**Dependencies:** Task 1.3  
**Deliverables:**
- Announcement system

---

### Task 6.2: Inventory Management
**Duration:** 2 days  
**Priority:** 🟡 MEDIUM  
**Subtasks:**
- [ ] Create Inventory model
- [ ] Item CRUD
- [ ] Stock tracking
- [ ] Borrow/return functionality
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 1.3  
**Deliverables:**
- Inventory system

---

### Task 6.3: Student Violations & Achievements
**Duration:** 3 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create StudentViolation model
- [ ] Create StudentAchievement model
- [ ] Record violations (with category & point)
- [ ] Record achievements
- [ ] Export student conduct report
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Violation & achievement tracking

---

### Task 6.4: Health & Permit Management
**Duration:** 2 days  
**Priority:** 🟡 MEDIUM  
**Subtasks:**
- [ ] Create StudentHealth model
- [ ] Create StudentPermit model
- [ ] Health records (medical info, allergies)
- [ ] Permit requests (sick leave, etc)
- [ ] Livewire components
- [ ] Tests

**Dependencies:** Task 2.1  
**Deliverables:**
- Health & permit management

---

## 🎯 Phase 7: Notifications & Dashboard Tasks

### Task 7.1: Email Notification System
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create NotificationConfig model
- [ ] Create NotificationTemplate model
- [ ] Create Notification model
- [ ] Create EmailService
- [ ] Create SendEmailJob
- [ ] Setup queue (Redis)
- [ ] Implement SMTP configuration UI
- [ ] Create common email templates (10+)
- [ ] Implement retry logic
- [ ] Test email functionality
- [ ] Tests

**Dependencies:** Task 1.2, Task 1.3  
**Deliverables:**
- Email notification system

---

### Task 7.2: Admin Dashboard
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Create DashboardController
- [ ] Create admin dashboard Livewire component
- [ ] Quick stats (students, teachers, staff, classes)
- [ ] Graphs (attendance, billing, users)
- [ ] Recent activities
- [ ] Pending approvals (PPDB, etc)
- [ ] Quick actions
- [ ] Tests

**Dependencies:** Task 1.3  
**Deliverables:**
- Admin dashboard

---

### Task 7.3: Teacher Dashboard
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create teacher dashboard Livewire component
- [ ] Schedule today
- [ ] Class attendance
- [ ] Ungraded assignments
- [ ] Recent announcements
- [ ] Tests

**Dependencies:** Task 1.3, Task 4.1  
**Deliverables:**
- Teacher dashboard

---

### Task 7.4: Student Dashboard
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create student dashboard (web + mobile)
- [ ] Today's schedule
- [ ] Card balance
- [ ] Upcoming assignments
- [ ] Recent grades
- [ ] Announcements
- [ ] Tests

**Dependencies:** Task 1.3, Task 3.4  
**Deliverables:**
- Student dashboard

---

### Task 7.5: Parent Dashboard
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Create parent dashboard
- [ ] Child's profile
- [ ] Child's schedule
- [ ] Attendance overview
- [ ] Recent grades
- [ ] Billing status
- [ ] Announcements
- [ ] Tests

**Dependencies:** Task 2.4, Task 1.3  
**Deliverables:**
- Parent dashboard

---

## 🎯 Phase 8: Quality & Deployment Tasks

### Task 8.1: Testing & QA
**Duration:** 5 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Write unit tests (Services, Models)
- [ ] Write feature tests (API endpoints)
- [ ] Write integration tests
- [ ] Achieve 70%+ code coverage
- [ ] Performance testing (load test)
- [ ] Security testing
- [ ] Manual QA & bug fixes

**Deliverables:**
- Comprehensive test suite

---

### Task 8.2: Documentation
**Duration:** 3 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] API documentation (Swagger/OpenAPI)
- [ ] Setup guide
- [ ] User roles guide
- [ ] Admin manual
- [ ] Developer guide
- [ ] Deployment guide

**Deliverables:**
- Complete documentation

---

### Task 8.3: Docker & Deployment
**Duration:** 3 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Dockerfile for production
- [ ] Docker Compose for development
- [ ] Environment configuration
- [ ] Database backup strategy
- [ ] Deployment script

**Deliverables:**
- Docker setup
- Deployment ready

---

### Task 8.4: Performance Optimization
**Duration:** 2 days  
**Priority:** 🟡 HIGH  
**Subtasks:**
- [ ] Query optimization (N+1 fixes)
- [ ] Add database indexes
- [ ] Cache configuration
- [ ] Asset minification
- [ ] CDN setup (optional)

**Deliverables:**
- Optimized production build

---

### Task 8.5: Security Audit & Hardening
**Duration:** 2 days  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] OWASP Top 10 review
- [ ] Dependency vulnerability scan
- [ ] Password security audit
- [ ] API authentication review
- [ ] CORS configuration
- [ ] Rate limiting
- [ ] Security headers
- [ ] SQL injection prevention
- [ ] XSS prevention

**Deliverables:**
- Security-hardened application

---

### Task 8.6: Launch & Go-Live
**Duration:** 1 day  
**Priority:** 🔴 CRITICAL  
**Subtasks:**
- [ ] Production database migration
- [ ] Data migration (if from legacy system)
- [ ] Backup procedures
- [ ] Monitoring setup
- [ ] Support documentation
- [ ] Go-live checklist

**Deliverables:**
- Live production application

---

## 📋 Epic Summary

| Phase | Epic | Total Weeks | Tasks |
|-------|------|-------------|-------|
| 1 | Core Foundation | 2 | 7 |
| 2 | Member Management | 2 | 5 |
| 3 | Academic Core | 2 | 4 |
| 4 | Academic Operations | 2 | 5 |
| 5 | Financial System | 2 | 5 |
| 6 | Admin & Features | 2 | 4 |
| 7 | Notifications & Dashboard | 2 | 5 |
| 8 | Quality & Deployment | 2 | 6 |
| **TOTAL** | **8 Phases** | **16 weeks** | **41 tasks** |

---

## 🚀 Execution Strategy

### Sprint Planning
- 1-2 week sprints
- Daily standup (15 min)
- Sprint review (friday)
- Sprint retrospective

### Task Assignment
- Group related tasks
- Parallel tasks where possible
- Dependencies clearly marked
- Code review required before merge

### Progress Tracking
- GitHub Projects / Jira
- Burndown chart
- PR reviews
- Release notes per phase

---

## ✅ Definition of Done

For each task:
- [ ] Code written & reviewed
- [ ] Tests passed (70%+ coverage)
- [ ] No console errors/warnings
- [ ] Database migrations clean
- [ ] Documentation updated
- [ ] Deployed to staging
- [ ] QA verified
- [ ] Ready for production
