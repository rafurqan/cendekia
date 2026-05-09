<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\AuditLogArchive;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AuditLogExportService
{
    /**
     * @return array<int, string>
     */
    public function csvHeaders(): array
    {
        return [
            'happened_at',
            'event_name',
            'category',
            'severity',
            'source',
            'outcome',
            'actor',
            'subject_type',
            'subject_id',
            'subject_label',
            'description',
            'ip_address',
            'method',
            'url',
            'request_id',
            'changes',
            'context',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<AuditLog>
     */
    public function query(array $filters = []): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $category = trim((string) ($filters['category'] ?? ''));
        $source = trim((string) ($filters['source'] ?? ''));
        $outcome = trim((string) ($filters['outcome'] ?? ''));
        $from = $this->dateValue($filters['from'] ?? null)?->startOfDay();
        $until = $this->dateValue($filters['until'] ?? null)?->endOfDay();

        return AuditLog::query()
            ->with('actor')
            ->when($search !== '', function (Builder $builder) use ($search): void {
                $builder->where(function (Builder $auditQuery) use ($search): void {
                    $auditQuery
                        ->where('event_name', 'like', '%'.$search.'%')
                        ->orWhere('description', 'like', '%'.$search.'%')
                        ->orWhere('subject_label', 'like', '%'.$search.'%')
                        ->orWhere('request_id', 'like', '%'.$search.'%');
                });
            })
            ->when($category !== '', fn (Builder $builder) => $builder->where('category', $category))
            ->when($source !== '', fn (Builder $builder) => $builder->where('source', $source))
            ->when($outcome !== '', fn (Builder $builder) => $builder->where('outcome', $outcome))
            ->when($from, fn (Builder $builder) => $builder->where('happened_at', '>=', $from))
            ->when($until, fn (Builder $builder) => $builder->where('happened_at', '<=', $until))
            ->orderBy('happened_at');
    }

    /**
     * @param  resource  $handle
     * @param  Builder<AuditLog>  $query
     */
    public function writeCsv($handle, Builder $query): int
    {
        fputcsv($handle, $this->csvHeaders());

        $count = 0;

        $query->chunk(500, function ($logs) use ($handle, &$count): void {
            foreach ($logs as $log) {
                fputcsv($handle, $this->csvRow($log));
                $count++;
            }
        });

        return $count;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportFileName(array $filters = []): string
    {
        $category = trim((string) ($filters['category'] ?? ''));
        $suffix = $category !== '' ? '-'.$category : '';

        return 'audit-logs'.$suffix.'-'.now()->format('Ymd-His').'.csv';
    }

    public function eligibleCount(int $retentionDays): int
    {
        return $this->retentionQuery($retentionDays)->count();
    }

    public function archiveAndPrune(int $retentionDays, ?string $disk = null, ?User $createdBy = null): ?AuditLogArchive
    {
        $query = $this->retentionQuery($retentionDays);

        if (! $query->exists()) {
            return null;
        }

        $cutoff = now()->subDays(max(1, $retentionDays))->endOfDay();
        $disk ??= (string) config('cendekia.audit.archive_disk', config('cendekia.storage.document_disk', 'minio'));
        $basePath = trim((string) config('cendekia.audit.archive_path', 'archives/audit-logs'), '/');
        $fileName = 'audit-logs-before-'.$cutoff->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.csv';
        $path = $basePath.'/'.$cutoff->format('Y/m').'/'.$fileName;
        $tempPath = tempnam(sys_get_temp_dir(), 'audit-log-archive-');

        if ($tempPath === false) {
            throw new \RuntimeException('Gagal membuat file sementara arsip audit log.');
        }

        $handle = fopen($tempPath, 'w+');

        if (! $handle) {
            throw new \RuntimeException('Gagal membuka file sementara arsip audit log.');
        }

        $recordCount = $this->writeCsv($handle, clone $query);
        fclose($handle);

        $stream = fopen($tempPath, 'r');

        if (! $stream) {
            throw new \RuntimeException('Gagal membaca file sementara arsip audit log.');
        }

        Storage::disk($disk)->put($path, $stream, ['visibility' => 'private']);
        fclose($stream);

        $bytes = filesize($tempPath) ?: 0;
        $checksum = hash_file('sha256', $tempPath) ?: null;
        @unlink($tempPath);

        return DB::transaction(function () use ($query, $disk, $path, $fileName, $recordCount, $bytes, $checksum, $cutoff, $retentionDays, $createdBy): AuditLogArchive {
            $archive = AuditLogArchive::query()->create([
                'created_by_user_id' => $createdBy?->getKey(),
                'reason' => 'retention',
                'disk' => $disk,
                'path' => $path,
                'file_name' => $fileName,
                'record_count' => $recordCount,
                'bytes' => $bytes,
                'checksum_sha256' => $checksum,
                'period_start' => (clone $query)->min('happened_at'),
                'period_end' => (clone $query)->max('happened_at'),
                'cutoff_at' => $cutoff,
                'filters' => [
                    'retention_days' => $retentionDays,
                    'cutoff_at' => $cutoff->toISOString(),
                ],
            ]);

            (clone $query)->delete();

            return $archive;
        });
    }

    /**
     * @return Builder<AuditLog>
     */
    protected function retentionQuery(int $retentionDays): Builder
    {
        $cutoff = now()->subDays(max(1, $retentionDays))->endOfDay();

        return AuditLog::query()
            ->with('actor')
            ->where('happened_at', '<=', $cutoff)
            ->orderBy('happened_at');
    }

    /**
     * @return array<int, string|null>
     */
    protected function csvRow(AuditLog $log): array
    {
        return [
            $log->happened_at?->toISOString(),
            $log->event_name,
            $log->category,
            $log->severity,
            $log->source,
            $log->outcome,
            $log->actor?->email ?? $log->actor?->name,
            $log->subject_type,
            $log->subject_id,
            $log->subject_label,
            $log->description,
            $log->ip_address,
            $log->method,
            $log->url,
            $log->request_id,
            $this->jsonValue($log->changes),
            $this->jsonValue($log->context),
        ];
    }

    protected function jsonValue(mixed $value): ?string
    {
        if ($value === null || $value === []) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) ?: null;
    }

    protected function dateValue(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        return Carbon::parse((string) $value);
    }
}
