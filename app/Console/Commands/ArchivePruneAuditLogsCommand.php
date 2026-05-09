<?php

namespace App\Console\Commands;

use App\Services\AuditLogExportService;
use Illuminate\Console\Command;

class ArchivePruneAuditLogsCommand extends Command
{
    protected $signature = 'audit-logs:archive-prune
        {--days= : Jumlah hari audit log disimpan aktif di database}
        {--disk= : Disk arsip tujuan}
        {--dry-run : Hitung kandidat tanpa membuat arsip atau menghapus data}';

    protected $description = 'Archive old audit logs to object storage and prune them from the database.';

    public function handle(AuditLogExportService $exportService): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('cendekia.audit.retention_days', 365)));
        $disk = $this->option('disk') ? (string) $this->option('disk') : (string) config('cendekia.audit.archive_disk', config('cendekia.storage.document_disk', 'minio'));

        if ((bool) $this->option('dry-run')) {
            $this->info($exportService->eligibleCount($days).' audit log akan diarsipkan dengan retention '.$days.' hari.');

            return self::SUCCESS;
        }

        $archive = $exportService->archiveAndPrune($days, $disk);

        if (! $archive) {
            $this->info('Tidak ada audit log yang melewati masa retention.');

            return self::SUCCESS;
        }

        $this->info($archive->record_count.' audit log diarsipkan ke '.$archive->disk.':'.$archive->path.'.');

        return self::SUCCESS;
    }
}
