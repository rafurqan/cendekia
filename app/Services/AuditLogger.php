<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $changes
     * @param  array<string, mixed>  $context
     */
    public function record(
        string $eventName,
        string $category,
        string $description,
        ?User $actor = null,
        Model|string|null $subject = null,
        array $changes = [],
        array $context = [],
    ): AuditLog {
        [$subjectType, $subjectId, $subjectLabel] = $this->normalizeSubject($subject);
        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'actor_user_id' => $actor?->getKey(),
            'event_name' => $eventName,
            'category' => $category,
            'description' => $description,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'changes' => $this->sanitizeArray($changes),
            'context' => $this->sanitizeArray($context),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'url' => $request?->fullUrl(),
            'method' => $request?->method(),
            'happened_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function sanitizeArray(array $payload): array
    {
        return collect($payload)
            ->take(30)
            ->mapWithKeys(function (mixed $value, string|int $key): array {
                $normalizedKey = (string) $key;

                return [$normalizedKey => $this->sanitizeValue($value, $normalizedKey)];
            })
            ->all();
    }

    protected function sanitizeValue(mixed $value, ?string $key = null, int $depth = 0): mixed
    {
        if ($depth >= 4) {
            return '[nested data omitted]';
        }

        if ($value instanceof UploadedFile) {
            return '[uploaded file omitted]';
        }

        if ($value instanceof Model) {
            return [
                'type' => $value->getMorphClass(),
                'id' => (string) $value->getKey(),
            ];
        }

        if (is_array($value)) {
            return collect($value)
                ->take(20)
                ->mapWithKeys(function (mixed $nestedValue, string|int $nestedKey) use ($depth): array {
                    $normalizedKey = (string) $nestedKey;

                    return [$normalizedKey => $this->sanitizeValue($nestedValue, $normalizedKey, $depth + 1)];
                })
                ->all();
        }

        if (is_object($value)) {
            return '[object omitted]';
        }

        if (! is_string($value)) {
            return $value;
        }

        if ($this->shouldStripKey($key) || $this->looksLikeBase64($value)) {
            return '[content omitted]';
        }

        if (Str::length($value) > 500) {
            return Str::limit($value, 120, '...[truncated]');
        }

        return $value;
    }

    protected function shouldStripKey(?string $key): bool
    {
        if ($key === null) {
            return false;
        }

        $normalized = Str::lower($key);

        foreach (['file', 'image', 'avatar', 'photo', 'document', 'attachment', 'binary', 'base64'] as $needle) {
            if (Str::contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }

    protected function looksLikeBase64(string $value): bool
    {
        if (Str::startsWith($value, 'data:') && Str::contains($value, ';base64,')) {
            return true;
        }

        return strlen($value) > 256
            && preg_match('/^[A-Za-z0-9+\/=\r\n]+$/', $value) === 1
            && base64_encode(base64_decode($value, true) ?: '') !== '';
    }

    /**
     * @return array{0: string|null, 1: string|null, 2: string|null}
     */
    protected function normalizeSubject(Model|string|null $subject): array
    {
        if ($subject instanceof Model) {
            return [
                $subject->getMorphClass(),
                (string) $subject->getKey(),
                $this->resolveSubjectLabel($subject),
            ];
        }

        if (is_string($subject) && $subject !== '') {
            return [null, null, $subject];
        }

        return [null, null, null];
    }

    protected function resolveSubjectLabel(Model $subject): ?string
    {
        return Arr::first(['name', 'full_name', 'title', 'email'], function (string $attribute) use ($subject): bool {
            return filled($subject->getAttribute($attribute));
        }, null)
            ? (string) $subject->getAttribute(Arr::first(['name', 'full_name', 'title', 'email'], fn (string $attribute): bool => filled($subject->getAttribute($attribute))))
            : null;
    }
}
