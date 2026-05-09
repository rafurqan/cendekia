<?php

namespace App\Http\Controllers\AuditLogs;

use App\Services\AuditLogExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogExportController
{
    public function __invoke(Request $request, AuditLogExportService $exportService): StreamedResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'source' => ['nullable', 'string', 'max:30'],
            'outcome' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date'],
        ]);

        $fileName = $exportService->exportFileName($filters);

        return response()->streamDownload(function () use ($exportService, $filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $exportService->writeCsv($handle, $exportService->query($filters));
            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
