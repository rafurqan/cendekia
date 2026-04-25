# 09 — Authentication & Token System

> **Web Auth:** Breeze session-based authentication
> **API Auth:** Laravel Sanctum + custom refresh token table
> **Strategy:** Session untuk dashboard, access token + refresh token untuk API
> **Status:** Phase 1 core foundation implemented
> **Last Updated:** 2026-04-22

---

## Current Implementation Snapshot

- Dashboard internal tetap memakai login berbasis session (`Breeze`), bukan token.
- Recovery password web aktif lewat halaman `forgot-password` yang langsung membuat password sementara acak, menyimpan hash baru ke DB, menandai `must_change_password`, lalu mem-publish pesan email ke RabbitMQ untuk dikirim via SMTP oleh consumer.
- Flow reset password berbasis token/link sudah tidak dipakai lagi pada baseline aktif.
- API auth aktif pada endpoint:
  - `POST /api/v1/auth/login`
  - `POST /api/v1/auth/refresh`
  - `GET /api/v1/auth/me`
  - `POST /api/v1/auth/logout`
- Access token disimpan di tabel `personal_access_tokens` milik Sanctum.
- Refresh token disimpan di tabel `api_refresh_tokens` dengan token yang di-hash.
- Access token expiry dan refresh token expiry dibaca dari:
  - `config/cendekia.php`
  - `config/sanctum.php`
- Refresh token rotation sudah aktif.
- User `inactive` dan `suspended` ditolak saat login API dan pada endpoint yang diproteksi.
- Response auth API aktif memakai copy Bahasa Indonesia.
- Auth web dan auth API sekarang memancarkan activity event yang kemudian dipersist ke `audit_logs`.
- Flag `must_change_password` pada web auth saat ini bersifat advisory untuk UI keamanan, bukan redirect paksa ke halaman profile.

> **Catatan implementasi log:** Event dan audit log dipisah. Event dipakai sebagai sinyal runtime setelah transaksi commit, sedangkan histori admin disimpan di tabel `audit_logs` yang sudah disanitasi agar tidak menyimpan file upload, binary, atau base64 mentah.

> **Catatan penting:** Beberapa bagian dokumen lama di bawah masih berisi catatan desain awal seperti `api_tokens`, `inactivity logout`, dan contoh payload lama. Untuk implementasi aktif phase 1, ikuti snapshot di atas dan code yang berjalan.

## 🎯 Overview

**Flow:**
1. User login → Sistem generate **access token** (short-lived, e.g., 2 hours) + **refresh token** (long-lived, e.g., 30 days)
2. Mobile/Web API gunakan **access token** untuk setiap request
3. Saat access token expired → Pakai **refresh token** untuk dapatkan access token baru (tanpa login ulang)
4. Saat refresh token expired → User harus login ulang
5. Auto-logout jika tidak ada aktivitas > **inactivity timeout** (e.g., 30 hari tanpa digunakan)

---

## 📋 API Endpoints

### 1. Login

**POST** `/api/v1/auth/login`

**Request:**
```json
{
    "email": "user@example.com",
    "password": "password123",
    "device_name": "Mobile App", // Optional: for tracking device
    "remember_me": false
}
```

**Response (200 OK):**
```json
{
    "user": {
        "id": "uuid",
        "name": "John Doe",
        "email": "user@example.com",
        "status": "active",
        "roles": ["admin"],
        "permissions": ["users.view", "users.create"]
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "access_token_expires_in": 7200,  // 2 hours in seconds
    "refresh_token_expires_in": 2592000  // 30 days in seconds
}
```

---

### 2. Refresh Token

**POST** `/api/v1/auth/refresh`

**Request:**
```json
{
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

**Response (200 OK):**
```json
{
    "user": {
        "id": "uuid",
        "name": "John Doe",
        "email": "user@example.com",
        "status": "active",
        "roles": ["admin"],
        "permissions": ["users.view", "users.create"]
    },
    "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "refresh_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
    "token_type": "Bearer",
    "access_token_expires_in": 7200,
    "refresh_token_expires_in": 2592000
}
```

**Response (401 Unauthorized):**
```json
{
    "message": "Refresh token sudah kedaluwarsa atau tidak valid."
}
```

---

### 3. Logout

**POST** `/api/v1/auth/logout`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Response (200 OK):**
```json
{
    "message": "Logout berhasil."
}
```

---

### 4. User Profile / Me

**GET** `/api/v1/auth/me`

**Headers:**
```
Authorization: Bearer {access_token}
```

**Response (200 OK):**
```json
{
    "user": {
        "id": "uuid",
        "name": "John Doe",
        "email": "user@example.com",
        "status": "active",
        "roles": ["admin"],
        "permissions": ["users.view", "users.create", "users.update"]
    }
}
```

---

## 🔐 Token Architecture

### Access Token
- **Duration:** 2 hours (configurable)
- **Stored in:** Request header (`Authorization: Bearer {token}`)
- **Purpose:** Authenticate API requests
- **When expires:** User must call `/refresh` endpoint

### Refresh Token
- **Duration:** 30 days (configurable)
- **Stored in:** Secure HTTP-only cookie atau localStorage (mobile)
- **Purpose:** Obtain new access token without re-login
- **When expires:** User must login again

### Inactivity Logout
- **Timeout:** 30 days (configurable)
- **Tracked by:** `api_tokens.last_used_at`
- **Logic:** If `last_used_at < NOW - 30 days` → Revoke token & require re-login
- **Trigger:** Background job yang run daily atau saat refresh token call

---

## 🗄️ Token Storage (api_tokens table)

```sql
INSERT INTO api_tokens (
    user_id,
    token_type,
    token_hash,
    expires_at,
    client_name,
    user_agent,
    ip_address,
    last_used_at,
    created_at
) VALUES (
    'user_uuid',
    'access',
    hash('token_value'),
    NOW() + INTERVAL '2 hours',
    'Mobile App',
    'Mozilla/5.0...',
    '192.168.1.1',
    NOW(),
    NOW()
);
```

**Note:**
- `token_hash` disimpan (bukan token plaintext) untuk keamanan
- Setiap request update `last_used_at` → untuk tracking aktivitas

---

## 🔄 Flow Diagram

```
┌─────────────────────────────────────────────────────┐
│ USER LOGIN                                          │
│ POST /api/v1/auth/login                             │
│ ↓                                                   │
│ Validate credentials                                │
│ Generate access token (2 hours)                     │
│ Generate refresh token (30 days)                    │
│ Store both in api_tokens table                      │
│ Return tokens to client                             │
└─────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────┐
│ CLIENT STORES TOKENS                                │
│ Access token → request header                       │
│ Refresh token → secure storage                      │
└─────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────┐
│ MAKE API REQUESTS                                   │
│ GET /api/v1/students                                │
│ Authorization: Bearer {access_token}                │
│ ↓                                                   │
│ Middleware verify token & permissions               │
│ ↓ Success: Process request                          │
│ ↓ Expired: Return 401 → Refresh                     │
└─────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────┐
│ ACCESS TOKEN EXPIRED                                │
│ POST /api/v1/auth/refresh                           │
│ { "refresh_token": "..." }                          │
│ ↓                                                   │
│ Validate refresh token (not expired, not revoked)   │
│ Generate new access token                           │
│ Return new token                                    │
│ ↓                                                   │
│ Retry original request with new token               │
└─────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────┐
│ INACTIVITY CHECK (Daily job)                        │
│ For each refresh token:                             │
│   If last_used_at < NOW - 30 days:                  │
│     → Revoke token                                  │
│     → User must login again next time                │
└─────────────────────────────────────────────────────┘
        ↓
┌─────────────────────────────────────────────────────┐
│ USER LOGOUT                                         │
│ POST /api/v1/auth/logout                            │
│ Authorization: Bearer {access_token}                │
│ ↓                                                   │
│ Revoke access token                                 │
│ Revoke associated refresh token                     │
│ Clear client storage                                │
└─────────────────────────────────────────────────────┘
```

---

## ⚙️ Configuration

**File:** `config/auth.php`

```php
return [
    'guards' => [
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],
    
    'token_config' => [
        'access_token_expires_in' => 7200,  // 2 hours
        'refresh_token_expires_in' => 2592000,  // 30 days
        'inactivity_timeout' => 2592000,  // 30 days
        'max_refresh_attempts' => 3,  // Per session
    ],
];
```

---

## 🛡️ Security Measures

1. **Token Hashing:** Token hash disimpan di DB (bukan plaintext)
2. **Token Rotation:** Setiap refresh → access token baru dengan hash baru
3. **IP Whitelist (Optional):** Boleh restrict token ke IP tertentu
4. **Device Tracking:** `client_name` + `user_agent` → detect suspicious login
5. **Rate Limiting:** Max 5 login attempts per 15 minutes
6. **HTTPS Only:** Semua API request harus HTTPS
7. **CORS:** Whitelist frontend domain

---

## 🔔 Refresh Token Rotation (Advanced)

Untuk keamanan lebih tinggi, bisa implement **refresh token rotation:**

**Logic:**
1. Setiap refresh request → Generate token baru, revoke token lama
2. Client harus update refresh token di localStorage
3. Mencegah token reuse attack

**Flow:**
```
POST /api/v1/auth/refresh
↓
{
    "access_token": "new_access_token",
    "refresh_token": "new_refresh_token"  ← BARU
}
↓
Client update localStorage dengan refresh token baru
↓
Old refresh token otomatis revoked
```

---

## 📊 Token Monitoring

**Query:** Cek token usage per user

```sql
SELECT 
    u.email,
    COUNT(t.id) as active_tokens,
    MAX(t.last_used_at) as last_activity,
    MAX(t.expires_at) as latest_expiry
FROM users u
LEFT JOIN api_tokens t ON u.id = t.user_id AND t.is_revoked = false
GROUP BY u.id, u.email
ORDER BY last_activity DESC;
```

---

## 🚨 Token Revocation Events

Tokens harus di-revoke otomatis saat:

| Event | Action |
|-------|--------|
| User logout | Revoke all tokens (atau specific device?) |
| User suspended | Revoke all tokens |
| Password changed | Revoke all tokens (force re-login) |
| Admin revoke token | Revoke specific token |
| Token expired | Auto-delete after 90 days (cleanup) |
| Inactivity | Revoke after 30 days (no activity) |

---

## 🧪 Testing Scenarios

### Scenario 1: Normal Login & Request Flow
```
1. Login → Get access + refresh token ✓
2. Use access token → Success ✓
3. Wait 2 hours → Token expired
4. Refresh → Get new access token ✓
5. Use new token → Success ✓
```

### Scenario 2: Inactivity Timeout
```
1. Login → Get refresh token ✓
2. No activity for 30 days
3. Background job revokes token
4. Next refresh request → 401 Unauthorized ✓
5. User must login again ✓
```

### Scenario 3: Token Revocation (Password Change)
```
1. User change password
2. All existing tokens revoked
3. User must login again ✓
```

---

## 📱 Frontend Implementation (Mobile App)

**React Native / Flutter example:**

```javascript
// Store tokens
AsyncStorage.setItem('access_token', response.access_token);
AsyncStorage.setItem('refresh_token', response.refresh_token);
AsyncStorage.setItem('access_token_expires_at', Date.now() + (response.access_token_expires_in * 1000));

// Interceptor: Add token to request
axios.interceptors.request.use(async (config) => {
    const token = await AsyncStorage.getItem('access_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

// Interceptor: Handle token refresh
axios.interceptors.response.use(
    response => response,
    async error => {
        if (error.response?.status === 401) {
            const refreshToken = await AsyncStorage.getItem('refresh_token');
            try {
                const response = await axios.post('/api/v1/auth/refresh', {
                    refresh_token: refreshToken
                });
                await AsyncStorage.setItem('access_token', response.data.access_token);
                // Retry original request
                return axios(error.config);
            } catch {
                // Refresh failed → Force logout
                await logout();
            }
        }
        return Promise.reject(error);
    }
);
```

---

## 💾 Database Cleanup

**Scheduled job (daily):**
```php
// app/Console/Commands/CleanupExpiredTokens.php

// Delete tokens yang expired > 90 hari
DELETE FROM api_tokens 
WHERE expires_at < NOW() - INTERVAL '90 days' 
AND is_revoked = true;

// Revoke tokens dengan inactivity > 30 hari
UPDATE api_tokens 
SET is_revoked = true, revoked_reason = 'Inactivity timeout'
WHERE last_used_at < NOW() - INTERVAL '30 days'
AND is_revoked = false;
```
