<?php

namespace App\Support\Excel;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelWorkbook
{
    public const CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<string, mixed>>  $rows
     * @param  array<string, array<int, mixed>>  $dropdowns
     */
    public function download(string $fileName, string $sheetTitle, array $headers, iterable $rows, array $dropdowns = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($dropdowns, $headers, $rows, $sheetTitle): void {
            $this->write($sheetTitle, $headers, $rows, $dropdowns);
        }, $fileName, [
            'Content-Type' => self::CONTENT_TYPE,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<string, mixed>>  $rows
     * @param  array<string, array<int, mixed>>  $dropdowns
     */
    public function write(string $sheetTitle, array $headers, iterable $rows, array $dropdowns = []): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->safeSheetTitle($sheetTitle));
        $sheet->freezePane('A2');

        foreach ($headers as $columnIndex => $header) {
            $sheet->setCellValueExplicit([$columnIndex + 1, 1], $header, DataType::TYPE_STRING);
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($columnIndex + 1))->setAutoSize(true);
        }

        $sheet->getStyle([1, 1, max(count($headers), 1), 1])->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '0F766E'],
            ],
        ]);

        $rowIndex = 2;
        foreach ($rows as $row) {
            foreach ($headers as $columnIndex => $header) {
                $this->writeValue($sheet, $columnIndex + 1, $rowIndex, $row[$header] ?? null);
            }

            $rowIndex++;
        }

        $this->applyDropdowns($spreadsheet, $sheet, $headers, $dropdowns);

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * @param  array<int, string>  $requiredHeaders
     * @return array<int, array{row_number: int, data: array<string, mixed>}>
     */
    public function readRows(UploadedFile $file, array $requiredHeaders, int $maxRows = 5000): array
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel tidak bisa dibaca.',
            ]);
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow > $maxRows + 1) {
            $spreadsheet->disconnectWorksheets();

            throw ValidationException::withMessages([
                'import_file' => "Maksimal {$maxRows} baris data per file Excel.",
            ]);
        }

        $headers = $this->headers($sheet, $highestColumn);
        $missingHeaders = array_values(array_diff($requiredHeaders, array_values($headers)));

        if ($missingHeaders !== []) {
            $spreadsheet->disconnectWorksheets();

            throw ValidationException::withMessages([
                'import_file' => 'Kolom wajib belum lengkap: '.implode(', ', $missingHeaders).'.',
            ]);
        }

        $rows = [];
        for ($rowIndex = 2; $rowIndex <= $highestRow; $rowIndex++) {
            $row = [];
            $hasValue = false;

            foreach ($headers as $columnIndex => $header) {
                $value = $this->readValue($sheet, $columnIndex, $rowIndex);
                $row[$header] = $value;
                $hasValue = $hasValue || ! $this->isBlank($value);
            }

            if ($hasValue) {
                $rows[] = [
                    'row_number' => $rowIndex,
                    'data' => $row,
                ];
            }
        }

        $spreadsheet->disconnectWorksheets();

        return $rows;
    }

    /**
     * @return array<int, string>
     */
    protected function headers(Worksheet $sheet, int $highestColumn): array
    {
        $headers = [];

        for ($columnIndex = 1; $columnIndex <= $highestColumn; $columnIndex++) {
            $header = $this->normalizeHeader($this->readValue($sheet, $columnIndex, 1));

            if ($header !== '') {
                $headers[$columnIndex] = $header;
            }
        }

        return $headers;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<string, array<int, mixed>>  $dropdowns
     */
    protected function applyDropdowns(Spreadsheet $spreadsheet, Worksheet $sheet, array $headers, array $dropdowns): void
    {
        $dropdowns = collect($dropdowns)
            ->map(fn (array $options): array => collect($options)
                ->map(fn (mixed $option): string => trim((string) $option))
                ->filter(fn (string $option): bool => $option !== '')
                ->unique()
                ->values()
                ->all())
            ->filter(fn (array $options): bool => $options !== [])
            ->all();

        if ($dropdowns === []) {
            return;
        }

        $referenceSheet = $spreadsheet->createSheet();
        $referenceSheet->setTitle('Referensi');
        $referenceSheet->freezePane('A2');

        $headerIndexes = array_flip($headers);
        $referenceColumn = 1;

        foreach ($dropdowns as $header => $options) {
            if (! array_key_exists($header, $headerIndexes)) {
                continue;
            }

            $referenceSheet->setCellValueExplicit([$referenceColumn, 1], $header, DataType::TYPE_STRING);
            $referenceSheet->getStyle([$referenceColumn, 1])->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '334155'],
                ],
            ]);
            $referenceSheet->getColumnDimension(Coordinate::stringFromColumnIndex($referenceColumn))->setAutoSize(true);

            foreach ($options as $rowIndex => $option) {
                $referenceSheet->setCellValueExplicit([$referenceColumn, $rowIndex + 2], $option, DataType::TYPE_STRING);
            }

            $this->applyDropdownToColumn(
                $sheet,
                (int) $headerIndexes[$header] + 1,
                "'Referensi'!\$".Coordinate::stringFromColumnIndex($referenceColumn).'$2:$'.Coordinate::stringFromColumnIndex($referenceColumn).'$'.(count($options) + 1),
            );

            $referenceColumn++;
        }

        $spreadsheet->setActiveSheetIndex(0);
    }

    protected function applyDropdownToColumn(Worksheet $sheet, int $columnIndex, string $formula): void
    {
        $validation = new DataValidation;
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_STOP);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setPromptTitle('Pilih dari daftar');
        $validation->setPrompt('Gunakan pilihan dropdown agar kode master data konsisten.');
        $validation->setErrorTitle('Pilihan tidak valid');
        $validation->setError('Gunakan nilai yang tersedia pada dropdown atau kosongkan jika kolom opsional.');
        $validation->setFormula1($formula);

        $column = Coordinate::stringFromColumnIndex($columnIndex);

        $sheet->setDataValidation("{$column}2:{$column}5001", $validation);
    }

    protected function readValue(Worksheet $sheet, int $columnIndex, int $rowIndex): mixed
    {
        $cell = $sheet->getCell([$columnIndex, $rowIndex]);
        $value = $cell->getValue();

        if (is_numeric($value) && ExcelDate::isDateTime($cell)) {
            return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
        }

        if ($value instanceof RichText) {
            return trim($value->getPlainText());
        }

        if (is_string($value)) {
            return trim($value);
        }

        return $value;
    }

    protected function writeValue(Worksheet $sheet, int $columnIndex, int $rowIndex, mixed $value): void
    {
        if ($value instanceof \DateTimeInterface) {
            $value = $value->format('Y-m-d');
        }

        if (is_bool($value)) {
            $value = $value ? 'active' : 'inactive';
        }

        $sheet->setCellValueExplicit(
            [$columnIndex, $rowIndex],
            $this->safeExportValue($value),
            DataType::TYPE_STRING,
        );
    }

    protected function normalizeHeader(mixed $value): string
    {
        return Str::of((string) $value)
            ->trim()
            ->lower()
            ->replaceMatches('/[\s\-]+/', '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();
    }

    protected function safeExportValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $value = is_scalar($value) ? trim((string) $value) : '';

        return preg_match('/^[=\-+@]/', $value) === 1 ? "'".$value : $value;
    }

    protected function safeSheetTitle(string $title): string
    {
        $title = Str::of($title)
            ->replaceMatches('/[\\\\\\/\\?\\*\\[\\]:]/', ' ')
            ->squish()
            ->limit(31, '')
            ->toString();

        return $title !== '' ? $title : 'Data';
    }

    protected function isBlank(mixed $value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }
}
