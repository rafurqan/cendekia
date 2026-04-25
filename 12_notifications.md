# 12 — Notification System & Email Configuration

> **Notification Types:** Email, SMS (future), Push Notification (future)
> **First Implementation:** Email with configurable SMTP
> **Last Updated:** 2025

---

## 🎯 Overview

Sistem notifikasi yang **flexible, configurable per sekolah**, dan **template-based** untuk:
- Email notifications (immediate implementation)
- SMS notifications (future)
- Push notifications (future)

---

## 📧 Email Notification System

### Architecture

```
┌─────────────────────────────────┐
│ Event triggered (e.g., user     │
│ registered, billing created)    │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ Event fired (UserRegistered)    │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ Listener dispatches             │
│ SendNotificationJob             │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ Queue job picked up             │
│ (Redis queue)                   │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ NotificationService             │
│ - Load template                 │
│ - Replace variables             │
│ - Load SMTP config              │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ Send via SMTP                   │
│ - Success: mark as sent         │
│ - Failure: retry logic          │
└──────────────┬──────────────────┘
               ↓
┌─────────────────────────────────┐
│ Log in notifications table      │
└─────────────────────────────────┘
```

---

## 🔧 SMTP Configuration (per School)

**Database:** `notification_configs` table

```sql
INSERT INTO notification_configs (
    school_id,
    notification_type,
    email_from_address,
    email_from_name,
    smtp_host,
    smtp_port,
    smtp_username,
    smtp_password,
    smtp_encryption,
    is_active
) VALUES (
    '550e8400-e29b-41d4-a716-446655440000',
    'email',
    'noreply@cendekia.sch.id',
    'Cendekia School',
    'smtp.gmail.com',
    587,
    'noreply@cendekia.sch.id',
    'encrypted_password_here',
    'tls',
    true
);
```

### SMTP Provider Examples

| Provider | Host | Port | Encryption |
|----------|------|------|-----------|
| **Gmail** | smtp.gmail.com | 587 | TLS |
| **Office 365** | smtp.office365.com | 587 | TLS |
| **AWS SES** | email-smtp.{region}.amazonaws.com | 587 | TLS |
| **SendGrid** | smtp.sendgrid.net | 587 | TLS |
| **Mailgun** | smtp.mailgun.org | 587 | TLS |
| **Local SMTP** | localhost | 1025 | None |

---

## 📝 Email Templates

### Template Storage (notification_templates table)

```sql
INSERT INTO notification_templates (
    school_id,
    slug,
    notification_type,
    subject,
    body,
    variables,
    is_active
) VALUES (
    'school_id',
    'user_registered',
    'email',
    'Welcome to Cendekia!',
    '<h1>Hi {user_name},</h1><p>Your account has been created. Click <a href="{activation_link}">here</a> to activate.</p>',
    '{"user_name": "", "activation_link": ""}',
    true
);
```

### Pre-built Templates

```
1. user_registered
2. user_password_reset
3. email_verification
4. billing_created
5. billing_reminder
6. billing_overdue
7. payment_confirmation
8. announcement_published
9. grade_published
10. student_enrolled
11. attendance_low
12. account_suspended
13. new_assignment
14. assignment_graded
... (more as needed)
```

### Template Variables (Liquid/Mustache syntax)

```
{user_name}         → User's first name
{user_email}        → User's email
{school_name}       → School name
{student_name}      → Student name
{class_name}        → Class name
{amount}            → Money amount
{due_date}          → Date
{link}              → Action link
{activation_link}   → Account activation link
{password_reset_link} → Password reset link
```

---

## 🔐 Encryption of Sensitive Data

SMTP password dan API keys harus **encrypted** di database.

**File:** `app/Services/Notification/EncryptionService.php`

```php
<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Crypt;

class EncryptionService
{
    public function encryptSmtpPassword($password): string
    {
        return Crypt::encryptString($password);
    }

    public function decryptSmtpPassword($encrypted): string
    {
        return Crypt::decryptString($encrypted);
    }
}
```

**Usage:**
```php
// When saving
$config->smtp_password = app(EncryptionService::class)->encryptSmtpPassword($password);

// When retrieving
$password = app(EncryptionService::class)->decryptSmtpPassword($config->smtp_password);
```

---

## 📨 Email Service (Core Logic)

**File:** `app/Services/Notification/EmailService.php`

```php
<?php

namespace App\Services\Notification;

use App\Models\NotificationConfig;
use App\Models\NotificationTemplate;
use App\Models\Notification;
use PHPMailer\PHPMailer\PHPMailer;
use Exception;

class EmailService
{
    private PHPMailer $mailer;
    private NotificationConfig $config;
    private EncryptionService $encryptionService;

    public function __construct(EncryptionService $encryptionService)
    {
        $this->encryptionService = $encryptionService;
        $this->mailer = new PHPMailer(true);
    }

    /**
     * Send email using custom SMTP config
     */
    public function sendEmail(
        string $schoolId,
        string $recipient,
        string $subject,
        string $body,
        ?string $templateId = null
    ): bool {
        try {
            // Load SMTP config for school
            $this->config = NotificationConfig::where([
                'school_id' => $schoolId,
                'notification_type' => 'email',
                'is_active' => true
            ])->firstOrFail();

            // Setup PHPMailer
            $this->setupMailer();

            // Set recipient
            $this->mailer->addAddress($recipient);

            // Set content
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $body;
            $this->mailer->isHTML(true);

            // Send
            $sent = $this->mailer->send();

            // Log
            $this->logNotification($schoolId, $recipient, $subject, 'sent');

            return $sent;

        } catch (Exception $e) {
            // Log failure
            $this->logNotification($schoolId, $recipient, $subject, 'failed', $e->getMessage());

            return false;
        }
    }

    /**
     * Send templated email
     */
    public function sendTemplatedEmail(
        string $schoolId,
        string $recipient,
        string $templateSlug,
        array $variables = []
    ): bool {
        // Load template
        $template = NotificationTemplate::where([
            'school_id' => $schoolId,
            'slug' => $templateSlug,
            'notification_type' => 'email'
        ])->firstOrFail();

        // Replace variables
        $subject = $this->replaceVariables($template->subject, $variables);
        $body = $this->replaceVariables($template->body, $variables);

        return $this->sendEmail($schoolId, $recipient, $subject, $body, $template->id);
    }

    private function setupMailer(): void
    {
        $password = $this->encryptionService->decryptSmtpPassword($this->config->smtp_password);

        $this->mailer->isSMTP();
        $this->mailer->Host = $this->config->smtp_host;
        $this->mailer->Port = $this->config->smtp_port;
        $this->mailer->SMTPAuth = true;
        $this->mailer->Username = $this->config->smtp_username;
        $this->mailer->Password = $password;
        $this->mailer->SMTPSecure = $this->config->smtp_encryption;

        $this->mailer->setFrom(
            $this->config->email_from_address,
            $this->config->email_from_name
        );
    }

    private function replaceVariables(string $text, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $text = str_replace("{{" . $key . "}}", $value, $text);
        }
        return $text;
    }

    private function logNotification(
        string $schoolId,
        string $recipient,
        string $subject,
        string $status,
        ?string $error = null
    ): void {
        Notification::create([
            'school_id' => $schoolId,
            'recipient' => $recipient,
            'subject' => $subject,
            'notification_type' => 'email',
            'status' => $status,
            'failed_reason' => $error,
        ]);
    }
}
```

---

## 🎯 Email Jobs (Queue)

**File:** `app/Jobs/SendEmailJob.php`

```php
<?php

namespace App\Jobs;

use App\Services\Notification\EmailService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private string $schoolId,
        private string $recipient,
        private string $subject,
        private string $body,
        private ?string $templateId = null
    ) {}

    public function handle(EmailService $emailService): void
    {
        $emailService->sendEmail(
            $this->schoolId,
            $this->recipient,
            $this->subject,
            $this->body,
            $this->templateId
        );
    }
}
```

**Usage:**
```php
SendEmailJob::dispatch(
    schoolId: auth()->user()->school_id,
    recipient: $user->email,
    subject: 'Welcome!',
    body: '<h1>Welcome to Cendekia!</h1>'
);
```

---

## 📧 Email Events & Listeners

**File:** `app/Events/UserRegistered.php`

```php
<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class UserRegistered
{
    use Dispatchable;

    public function __construct(public User $user) {}
}
```

**File:** `app/Listeners/SendWelcomeEmail.php`

```php
<?php

namespace App\Listeners;

use App\Events\UserRegistered;
use App\Jobs\SendEmailJob;

class SendWelcomeEmail
{
    public function handle(UserRegistered $event): void
    {
        SendEmailJob::dispatch(
            schoolId: $event->user->school_id,
            recipient: $event->user->email,
            templateSlug: 'user_registered',
            variables: [
                'user_name' => $event->user->first_name,
                'activation_link' => route('verify-email', ['token' => 'xxx'])
            ]
        );
    }
}
```

---

## 🔄 Retry Logic

**Configuration:** `config/queue.php`

```php
return [
    'failed' => [
        'driver' => 'database',
        'database' => 'default',
        'table' => 'failed_jobs',
    ],

    'connections' => [
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'retry_after' => 90,  // Retry after 90 seconds
            'block_for' => null,
        ],
    ],
];
```

**Auto-retry in notification table:**
```php
// If send failed, try again later
if ($notification->status === 'failed' && $notification->retry_count < 3) {
    $notification->update([
        'retry_count' => $notification->retry_count + 1,
        'next_retry_at' => now()->addMinutes(5)
    ]);
    
    SendEmailJob::dispatch(...)->delay(now()->addMinutes(5));
}
```

---

## 🔐 Admin Configuration UI (Livewire)

**File:** `app/Livewire/Admin/NotificationSettings.php`

```php
<?php

namespace App\Http\Livewire\Admin;

use App\Models\NotificationConfig;
use App\Services\Notification\EncryptionService;
use Livewire\Component;

class NotificationSettings extends Component
{
    public $smtpHost;
    public $smtpPort;
    public $smtpUsername;
    public $smtpPassword;
    public $emailFromAddress;
    public $emailFromName;
    public $smtpEncryption = 'tls';

    public function save()
    {
        $encryptionService = app(EncryptionService::class);

        NotificationConfig::updateOrCreate(
            [
                'school_id' => auth()->user()->school_id,
                'notification_type' => 'email'
            ],
            [
                'smtp_host' => $this->smtpHost,
                'smtp_port' => $this->smtpPort,
                'smtp_username' => $this->smtpUsername,
                'smtp_password' => $encryptionService->encryptSmtpPassword($this->smtpPassword),
                'email_from_address' => $this->emailFromAddress,
                'email_from_name' => $this->emailFromName,
                'smtp_encryption' => $this->smtpEncryption,
                'is_active' => true
            ]
        );

        session()->flash('message', 'Notification config saved!');
    }

    public function testEmail()
    {
        // Send test email to admin
        SendEmailJob::dispatch(
            auth()->user()->school_id,
            auth()->user()->email,
            'Test Email from Cendekia',
            '<h1>If you see this, SMTP is working!</h1>'
        );

        session()->flash('message', 'Test email sent!');
    }

    public function render()
    {
        return view('livewire.admin.notification-settings');
    }
}
```

---

## 📊 Monitoring & Debugging

**Query:** Check notification send status

```sql
SELECT 
    COUNT(*) total,
    status,
    notification_type,
    TO_CHAR(created_at, 'YYYY-MM-DD') as date
FROM notifications
GROUP BY status, notification_type, date
ORDER BY date DESC;
```

**Query:** Failed notifications

```sql
SELECT 
    id, recipient, subject, failed_reason, created_at
FROM notifications
WHERE status = 'failed'
AND retry_count < max_retries
ORDER BY created_at DESC
LIMIT 20;
```

---

## 📱 SMS Notifications (Future)

When ready to implement, same pattern:

1. Create `SmsService` class
2. Add SMS provider config (Twilio, Nexmo, etc)
3. Create SMS job + listener
4. Template management for SMS

---

## 🔔 Push Notifications (Future)

Firebase Cloud Messaging implementation:

1. Store FCM tokens per user device
2. Create `PushService` class
3. Queue + listener pattern
4. Template management for push

---

## 🧪 Testing Notifications

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Jobs\SendEmailJob;
use Illuminate\Support\Facades\Queue;

class NotificationTest extends TestCase
{
    public function test_send_email_job()
    {
        Queue::fake();

        SendEmailJob::dispatch(
            'school-id',
            'user@example.com',
            'Test Subject',
            'Test Body'
        );

        Queue::assertPushed(SendEmailJob::class);
    }
}
```

---

## 📋 Notification Templates Roadmap

**Phase 1 (MVP):**
- user_registered ✓
- user_password_reset ✓
- billing_created ✓
- billing_reminder ✓
- payment_confirmation ✓
- announcement_published ✓

**Phase 2:**
- grade_published
- attendance_low
- new_assignment
- assignment_graded

**Phase 3:**
- student_enrolled
- account_suspended
- billing_overdue
- student_achievement
