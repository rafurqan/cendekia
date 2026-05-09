<?php

namespace App\Services\BulkData;

use App\Enums\Gender;
use App\Enums\UserStatus;
use App\Services\RecordAccessService;
use App\Support\Excel\ExcelWorkbook;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class BaseExcelDataService
{
    public function __construct(
        protected ExcelWorkbook $excel,
        protected RecordAccessService $access,
    ) {}

    /**
     * @param  array<int, string>  $requiredHeaders
     * @param  callable(array<string, mixed>, int): void  $callback
     * @return array{imported_count: int, failed_count: int, errors: array<int, string>}
     */
    protected function importRows(UploadedFile $file, array $requiredHeaders, callable $callback): array
    {
        $rows = $this->excel->readRows($file, $requiredHeaders);
        $result = [
            'imported_count' => 0,
            'failed_count' => 0,
            'errors' => [],
        ];

        foreach ($rows as $entry) {
            try {
                $callback($entry['data'], $entry['row_number']);
                $result['imported_count']++;
            } catch (Throwable $exception) {
                $result['failed_count']++;
                $result['errors'][] = $this->rowError($entry['row_number'], $exception);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function value(array $row, string $key): string
    {
        $value = $row[$key] ?? '';

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) && floor($value) === $value) {
            return (string) (int) $value;
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function nullableValue(array $row, string $key): ?string
    {
        $value = $this->value($row, $key);

        return $value === '' ? null : $value;
    }

    protected function normalizeGender(?string $value): string
    {
        $normalized = str($value ?? '')->lower()->squish()->replace([' ', '_'], '-')->toString();

        return match ($normalized) {
            'male', 'm', 'l', 'laki-laki', 'lakilaki' => Gender::Male->value,
            'female', 'f', 'p', 'perempuan' => Gender::Female->value,
            default => throw ValidationException::withMessages([
                'gender' => 'Gender harus diisi dengan male/female, laki-laki/perempuan, atau L/P.',
            ]),
        };
    }

    protected function normalizeStatus(?string $value): string
    {
        $normalized = str($value ?: UserStatus::Active->value)->lower()->squish()->replace(' ', '_')->toString();

        return match ($normalized) {
            'active', 'aktif', '1', 'yes', 'ya' => UserStatus::Active->value,
            'inactive', 'inaktif', 'nonaktif', 'non_aktif', '0', 'no', 'tidak' => UserStatus::Inactive->value,
            'suspended', 'suspend', 'ditangguhkan' => UserStatus::Suspended->value,
            default => throw ValidationException::withMessages([
                'status' => 'Status harus active, inactive, atau suspended.',
            ]),
        };
    }

    protected function normalizeBoolean(?string $value, bool $default = true): bool
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        $normalized = str($value)->lower()->squish()->replace(' ', '_')->toString();

        return match ($normalized) {
            'active', 'aktif', '1', 'yes', 'ya', 'true' => true,
            'inactive', 'inaktif', 'nonaktif', 'non_aktif', '0', 'no', 'tidak', 'false' => false,
            default => throw ValidationException::withMessages([
                'is_active' => 'Status aktif harus active/inactive, yes/no, atau 1/0.',
            ]),
        };
    }

    protected function importFileError(string $message): ValidationException
    {
        return ValidationException::withMessages([
            'import_file' => $message,
        ]);
    }

    protected function rowError(int $rowNumber, Throwable $exception): string
    {
        if ($exception instanceof ValidationException) {
            return 'Baris '.$rowNumber.': '.$this->validationMessages($exception)->implode(' ');
        }

        report($exception);

        return 'Baris '.$rowNumber.': data gagal diproses. Periksa kembali isi baris atau hubungi admin.';
    }

    /**
     * @return Collection<int, string>
     */
    protected function validationMessages(ValidationException $exception): Collection
    {
        return collect($exception->errors())
            ->flatten()
            ->map(fn (mixed $message): string => (string) $message)
            ->values();
    }
}
