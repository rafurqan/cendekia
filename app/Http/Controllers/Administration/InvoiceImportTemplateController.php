<?php

namespace App\Http\Controllers\Administration;

use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceImportTemplateController
{
    public function __invoke(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            echo "\xEF\xBB\xBF";

            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'institution_code',
                'student_nis',
                'student_nisn',
                'student_name',
                'title',
                'amount',
                'due_date',
                'issued_date',
                'description',
                'notes',
            ]);

            fputcsv($handle, [
                'school',
                'SIS-2026-0001',
                '',
                '',
                'SPP Mei',
                '450000',
                '2026-05-10',
                '2026-05-01',
                'Tagihan bulanan',
                'Contoh baris. Hapus sebelum import data asli.',
            ]);

            fclose($handle);
        }, 'template-import-tagihan.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
