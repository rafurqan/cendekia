# 08 — Database Schema & ERD

> **Database:** PostgreSQL
> **Naming Convention:** snake_case
> **Primary Key:** UUID v4
> **Last Updated:** 2025

---

## 📊 Core Tables (Phase 1)

### 1. `schools`
Konfigurasi dasar sekolah (multi-tenant ready).

```sql
CREATE TABLE schools (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(255) NOT NULL,
    abbreviation VARCHAR(50),
    logo_url VARCHAR(500),
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    website VARCHAR(100),
    founded_year INTEGER,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);
```

---

### 2. `roles`
Role dasar sistem (Admin, Staff, Guru, Siswa, OrangTua).

```sql
CREATE TABLE roles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    name VARCHAR(50) NOT NULL UNIQUE,
    display_name VARCHAR(100),
    description TEXT,
    is_system BOOLEAN DEFAULT false,  -- true untuk Admin, Staff, dsb
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_roles_school_id ON roles(school_id);
CREATE INDEX idx_roles_name ON roles(name);
```

---

### 3. `permissions`
Daftar semua permission di sistem.

```sql
CREATE TABLE permissions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL UNIQUE,  -- e.g., "users.view", "users.create"
    display_name VARCHAR(100),
    description TEXT,
    module VARCHAR(50),  -- e.g., "users", "academic", "finance"
    action VARCHAR(50),  -- e.g., "view", "create", "update", "delete"
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_permissions_module ON permissions(module);
CREATE INDEX idx_permissions_action ON permissions(action);
```

---

### 4. `role_permissions` (Pivot)
Mapping role ke permissions (many-to-many).

```sql
CREATE TABLE role_permissions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    role_id UUID NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    permission_id UUID NOT NULL REFERENCES permissions(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(role_id, permission_id)
);

CREATE INDEX idx_role_permissions_role_id ON role_permissions(role_id);
CREATE INDEX idx_role_permissions_permission_id ON role_permissions(permission_id);
```

---

### 5. `users`
User dalam sistem (semua role).

```sql
CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    role_id UUID NOT NULL REFERENCES roles(id) ON DELETE RESTRICT,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50),
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    phone VARCHAR(20),
    avatar_url VARCHAR(500),
    bio TEXT,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    email_verified_at TIMESTAMP NULL,
    email_verification_token VARCHAR(255) NULL,
    
    -- Password reset
    password_reset_token VARCHAR(255) NULL,
    password_reset_expires_at TIMESTAMP NULL,
    
    -- Account info
    last_login_at TIMESTAMP NULL,
    last_login_ip VARCHAR(45),  -- IPv4 or IPv6
    login_attempt_count INTEGER DEFAULT 0,
    locked_until TIMESTAMP NULL,
    
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    updated_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_users_school_id ON users(school_id);
CREATE INDEX idx_users_role_id ON users(role_id);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_status ON users(status);
```

---

### 6. `api_tokens`
Lifetime + Refresh token untuk API (mobile, web).

```sql
CREATE TABLE api_tokens (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_type ENUM('access', 'refresh') NOT NULL,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    
    -- Token expiry
    expires_at TIMESTAMP NOT NULL,
    
    -- Refresh token tracking
    refresh_token_id UUID REFERENCES api_tokens(id) ON DELETE CASCADE,
    
    -- Device & client info
    client_name VARCHAR(100),  -- e.g., "Mobile App", "Web Browser"
    user_agent TEXT,
    ip_address VARCHAR(45),
    
    -- Status
    is_revoked BOOLEAN DEFAULT false,
    revoked_at TIMESTAMP NULL,
    revoked_reason VARCHAR(255),
    
    last_used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_api_tokens_user_id ON api_tokens(user_id);
CREATE INDEX idx_api_tokens_token_hash ON api_tokens(token_hash);
CREATE INDEX idx_api_tokens_is_revoked ON api_tokens(is_revoked);
CREATE INDEX idx_api_tokens_expires_at ON api_tokens(expires_at);
```

---

### 7. `audit_logs`
Logging semua aktivitas user (compliance & debugging).

```sql
CREATE TABLE audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    
    -- Action details
    action VARCHAR(100),  -- e.g., "user_created", "permission_changed"
    module VARCHAR(50),
    entity_type VARCHAR(100),  -- e.g., "User", "Student", "Grade"
    entity_id UUID,
    
    -- Changes
    old_values JSONB,
    new_values JSONB,
    
    -- Request context
    ip_address VARCHAR(45),
    user_agent TEXT,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id);
CREATE INDEX idx_audit_logs_school_id ON audit_logs(school_id);
CREATE INDEX idx_audit_logs_action ON audit_logs(action);
CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at);
```

---

### 8. `academic_years`
Tahun ajaran (fondasi akademik).

```sql
CREATE TABLE academic_years (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    name VARCHAR(50) NOT NULL,  -- e.g., "2024/2025"
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT false,  -- Hanya 1 yang aktif
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    UNIQUE(school_id, name)
);

CREATE INDEX idx_academic_years_school_id ON academic_years(school_id);
CREATE INDEX idx_academic_years_is_active ON academic_years(is_active);
```

---

### 9. `classrooms`
Kelas (7A, 8B, dsb).

```sql
CREATE TABLE classrooms (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    academic_year_id UUID NOT NULL REFERENCES academic_years(id) ON DELETE CASCADE,
    name VARCHAR(50) NOT NULL,  -- e.g., "7A", "11 IPA"
    grade_level INTEGER,  -- e.g., 7, 8, 9, 10, 11, 12
    homeroom_teacher_id UUID REFERENCES users(id) ON DELETE SET NULL,
    capacity INTEGER,
    room_location VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    UNIQUE(academic_year_id, name)
);

CREATE INDEX idx_classrooms_academic_year_id ON classrooms(academic_year_id);
CREATE INDEX idx_classrooms_homeroom_teacher_id ON classrooms(homeroom_teacher_id);
```

---

### 10. `user_profiles`
Extended user info per role (Siswa, Guru, Staf, OrangTua).

```sql
CREATE TABLE user_profiles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE UNIQUE,
    profile_type ENUM('student', 'teacher', 'staff', 'parent', 'other'),
    
    -- Shared fields
    date_of_birth DATE,
    gender ENUM('male', 'female', 'other'),
    religion VARCHAR(50),
    address TEXT,
    city VARCHAR(100),
    province VARCHAR(100),
    postal_code VARCHAR(20),
    
    -- Student specific
    nis VARCHAR(50),  -- Nomor Induk Siswa
    nisn VARCHAR(50),  -- Nomor Induk Siswa Nasional
    classroom_id UUID REFERENCES classrooms(id) ON DELETE SET NULL,
    enrollment_date DATE,
    status ENUM('active', 'graduated', 'transferred', 'dropped_out') DEFAULT 'active',
    
    -- Teacher specific
    nip VARCHAR(50),  -- Nomor Induk Pegawai
    specialization VARCHAR(100),
    license_number VARCHAR(100),
    
    -- Staff specific
    position VARCHAR(100),
    department VARCHAR(100),
    
    -- Parent specific
    parent_relationship VARCHAR(50),  -- Father, Mother, Guardian
    parent_email VARCHAR(100),
    parent_phone VARCHAR(20),
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

CREATE INDEX idx_user_profiles_user_id ON user_profiles(user_id);
CREATE INDEX idx_user_profiles_profile_type ON user_profiles(profile_type);
CREATE INDEX idx_user_profiles_classroom_id ON user_profiles(classroom_id);
```

---

### 11. `notification_configs`
Konfigurasi notifikasi (Email, SMS, Push).

```sql
CREATE TABLE notification_configs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    notification_type ENUM('email', 'sms', 'push') NOT NULL,
    
    -- Email config
    email_from_address VARCHAR(100),
    email_from_name VARCHAR(100),
    smtp_host VARCHAR(100),
    smtp_port INTEGER,
    smtp_username VARCHAR(100),
    smtp_password VARCHAR(255),  -- Encrypted
    smtp_encryption ENUM('tls', 'ssl', 'none'),
    
    -- SMS config (future)
    sms_provider VARCHAR(50),  -- twilio, nexmo, dsb
    sms_api_key VARCHAR(255),  -- Encrypted
    
    -- Push notification config (future)
    push_provider VARCHAR(50),  -- firebase, onesignal, dsb
    push_api_key VARCHAR(255),  -- Encrypted
    
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(school_id, notification_type)
);

CREATE INDEX idx_notification_configs_school_id ON notification_configs(school_id);
```

---

### 12. `notification_templates`
Template notifikasi yang reusable.

```sql
CREATE TABLE notification_templates (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    school_id UUID NOT NULL REFERENCES schools(id) ON DELETE CASCADE,
    slug VARCHAR(100),  -- e.g., "user_registered", "payment_reminder"
    notification_type ENUM('email', 'sms', 'push'),
    
    subject VARCHAR(255),
    body TEXT,
    variables JSONB,  -- e.g., {"name": "{user_name}", "date": "{date}"}
    
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(school_id, slug, notification_type)
);

CREATE INDEX idx_notification_templates_school_id ON notification_templates(school_id);
```

---

### 13. `notifications`
Sent notifications record.

```sql
CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    template_id UUID REFERENCES notification_templates(id) ON DELETE SET NULL,
    
    notification_type ENUM('email', 'sms', 'push'),
    recipient VARCHAR(255),  -- email, phone, or push token
    subject VARCHAR(255),
    body TEXT,
    
    -- Status
    status ENUM('pending', 'sent', 'failed', 'bounced') DEFAULT 'pending',
    sent_at TIMESTAMP NULL,
    failed_reason TEXT,
    
    -- Retry
    retry_count INTEGER DEFAULT 0,
    max_retries INTEGER DEFAULT 3,
    next_retry_at TIMESTAMP NULL,
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_notifications_user_id ON notifications(user_id);
CREATE INDEX idx_notifications_status ON notifications(status);
CREATE INDEX idx_notifications_created_at ON notifications(created_at);
```

---

## 📊 Entity Relationship Diagram (Text)

```
schools (1) ──→ (many) roles
        ├──→ (many) users
        ├──→ (many) academic_years
        ├──→ (many) notification_configs
        └──→ (many) notification_templates

roles (many) ──→ (many) permissions [via role_permissions]

users (1) ──→ (1) user_profiles
      ├──→ (many) api_tokens
      ├──→ (many) audit_logs
      ├──→ (many) notifications
      └──→ (1) role

academic_years (1) ──→ (many) classrooms

classrooms (many) ──→ (1) users (homeroom_teacher)

notification_templates (many) ──→ (1) notifications
```

---

## 🔧 Migration Strategy

1. Create base tables: `schools`, `roles`, `permissions`, `role_permissions`
2. Create auth tables: `users`, `api_tokens`
3. Create logging tables: `audit_logs`
4. Create academic tables: `academic_years`, `classrooms`, `user_profiles`
5. Create notification tables: `notification_configs`, `notification_templates`, `notifications`

---

## 📝 Naming Conventions

| Convention | Example |
|------------|---------|
| Tables | `users`, `api_tokens`, `user_profiles` |
| Columns | `user_id`, `is_active`, `created_at` |
| Enums | `status`, `notification_type` |
| Indexes | `idx_users_email`, `idx_school_id` |
| Foreign Keys | Automatic (no need to name) |

---

## 🔐 Data Security

- **Passwords:** Bcrypt hashing (Laravel Hash)
- **Sensitive data:** SMTP password, SMS API key → Encrypted (Laravel Crypt)
- **PII:** Comply dengan regulasi data protection
- **Audit trails:** Semua perubahan user di-log di `audit_logs`
