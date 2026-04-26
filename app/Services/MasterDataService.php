<?php

namespace App\Services;

use App\Models\AcademicAssignment;
use App\Models\AcademicAttendance;
use App\Models\AcademicEvent;
use App\Models\AcademicReportCard;
use App\Models\AcademicSchedule;
use App\Models\AcademicSubject;
use App\Models\AdministrationInvoice;
use App\Models\Announcement;
use App\Models\Classroom;
use App\Models\DonationProgram;
use App\Models\FinanceAccount;
use App\Models\FinanceJournalEntry;
use App\Models\GuestBook;
use App\Models\InventoryItem;
use App\Models\ParentProfile;
use App\Models\PpdbRegistration;
use App\Models\PpdbWebSetting;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Support\MasterData\MasterDataRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MasterDataService
{
    public function save(string $sectionKey, array $attributes, ?string $recordId = null): Model
    {
        $config = MasterDataRegistry::section($sectionKey);
        $modelClass = $config['model'];

        /** @var Model $record */
        $record = $recordId
            ? $modelClass::query()->findOrFail($recordId)
            : new $modelClass;

        $payload = $this->normalizeAttributes($sectionKey, $attributes);

        $this->guardBeforeSave($sectionKey, $record, $payload);

        $record->fill($payload);
        $record->save();

        if ($sectionKey === 'academic_years' && (bool) $record->getAttribute('is_active')) {
            $modelClass::query()
                ->whereKeyNot($record->getKey())
                ->update(['is_active' => false]);
        }

        return $record->fresh();
    }

    /**
     * @return array{can_delete: bool, total: int, usage: array<int, array{label: string, count: int}>, message: string}
     */
    public function deleteResolution(string $sectionKey, Model $record): array
    {
        $config = MasterDataRegistry::section($sectionKey);
        $usage = $this->usageSummary($sectionKey, $record);
        $total = collect($usage)->sum('count');

        if (($config['delete_policy'] ?? 'delete_unused') === 'archive_only') {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Master ini hanya bisa dinonaktifkan. Simpan status nonaktif agar tidak muncul di input baru.',
            ];
        }

        if ($total > 0) {
            return [
                'can_delete' => false,
                'total' => $total,
                'usage' => $usage,
                'message' => 'Data sudah dipakai record lain. Gunakan status nonaktif agar histori existing tetap aman.',
            ];
        }

        return [
            'can_delete' => true,
            'total' => 0,
            'usage' => [],
            'message' => 'Data belum dipakai. Aman dihapus permanen.',
        ];
    }

    public function delete(string $sectionKey, string $recordId): void
    {
        if (blank($recordId)) {
            return;
        }

        $config = MasterDataRegistry::section($sectionKey);
        $modelClass = $config['model'];

        /** @var Model $record */
        $record = $modelClass::query()->findOrFail($recordId);
        $resolution = $this->deleteResolution($sectionKey, $record);

        if (! $resolution['can_delete']) {
            throw ValidationException::withMessages([
                'delete' => $resolution['message'],
            ]);
        }

        $record->delete();
    }

    public function recordLabel(string $sectionKey, Model $record): string
    {
        return match ($sectionKey) {
            'classrooms' => (string) $record->getAttribute('name'),
            default => (string) ($record->getAttribute('name') ?: $record->getAttribute('title') ?: $record->getKey()),
        };
    }

    public function recordMeta(string $sectionKey, Model $record): string
    {
        return match ($sectionKey) {
            'academic_years' => trim(collect([
                filled($record->getAttribute('start_date')) ? Carbon::parse((string) $record->getAttribute('start_date'))->format('d M Y') : null,
                filled($record->getAttribute('end_date')) ? Carbon::parse((string) $record->getAttribute('end_date'))->format('d M Y') : null,
            ])->filter()->implode(' - ')),
            'classrooms' => collect([
                $record->getAttribute('code'),
                $record->academicYear?->name,
                $record->gradeLevel?->name,
                $record->major?->name,
            ])->filter()->implode(' · '),
            'dorm_rooms' => collect([
                $record->getAttribute('code'),
                filled($record->getAttribute('capacity')) ? 'Kapasitas '.number_format((int) $record->getAttribute('capacity')) : null,
            ])->filter()->implode(' · '),
            'student_tags' => collect([
                $record->getAttribute('code'),
                $record->getAttribute('color'),
            ])->filter()->implode(' · '),
            'announcement_templates' => collect([
                $record->getAttribute('channel'),
                $record->getAttribute('subject'),
            ])->filter()->implode(' · '),
            default => (string) ($record->getAttribute('code') ?: ''),
        };
    }

    /**
     * @return array<int, array{label: string, count: int}>
     */
    public function usageSummary(string $sectionKey, Model $record): array
    {
        $rows = match ($sectionKey) {
            'institutions' => [
                ['label' => 'Staf', 'count' => StaffProfile::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Guru', 'count' => Teacher::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Siswa', 'count' => Student::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'PPDB', 'count' => PpdbRegistration::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Setting PPDB', 'count' => PpdbWebSetting::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Mapel', 'count' => AcademicSubject::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Jadwal', 'count' => AcademicSchedule::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Presensi', 'count' => AcademicAttendance::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Tugas', 'count' => AcademicAssignment::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Kalender', 'count' => AcademicEvent::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Rapor', 'count' => AcademicReportCard::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Tagihan', 'count' => AdministrationInvoice::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Donasi', 'count' => DonationProgram::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Pengumuman', 'count' => Announcement::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Buku Tamu', 'count' => GuestBook::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Inventaris', 'count' => InventoryItem::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Akun Keuangan', 'count' => FinanceAccount::query()->where('institution_id', $record->getKey())->count()],
                ['label' => 'Jurnal Keuangan', 'count' => FinanceJournalEntry::query()->where('institution_id', $record->getKey())->count()],
            ],
            'rank_groups' => [
                ['label' => 'Staf', 'count' => StaffProfile::query()->where('rank_group_id', $record->getKey())->count()],
                ['label' => 'Guru', 'count' => Teacher::query()->where('rank_group_id', $record->getKey())->count()],
            ],
            'education_levels' => [
                ['label' => 'Staf', 'count' => StaffProfile::query()->where('education_level_id', $record->getKey())->count()],
                ['label' => 'Guru', 'count' => Teacher::query()->where('education_level_id', $record->getKey())->count()],
            ],
            'staff_types' => [
                ['label' => 'Staf', 'count' => StaffProfile::query()->where('staff_type_id', $record->getKey())->count()],
            ],
            'teacher_types' => [
                ['label' => 'Guru', 'count' => Teacher::query()->where('teacher_type_id', $record->getKey())->count()],
            ],
            'academic_years' => [
                ['label' => 'Kelas', 'count' => Classroom::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Siswa', 'count' => Student::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'PPDB', 'count' => PpdbRegistration::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Setting PPDB', 'count' => PpdbWebSetting::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Jadwal', 'count' => AcademicSchedule::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Presensi', 'count' => AcademicAttendance::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Tugas', 'count' => AcademicAssignment::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Kalender', 'count' => AcademicEvent::query()->where('academic_year_id', $record->getKey())->count()],
                ['label' => 'Rapor', 'count' => AcademicReportCard::query()->where('academic_year_id', $record->getKey())->count()],
            ],
            'grade_levels' => [
                ['label' => 'Kelas', 'count' => Classroom::query()->where('grade_level_id', $record->getKey())->count()],
                ['label' => 'Siswa', 'count' => Student::query()->where('grade_level_id', $record->getKey())->count()],
                ['label' => 'Mapel', 'count' => AcademicSubject::query()->where('grade_level_id', $record->getKey())->count()],
            ],
            'majors' => [
                ['label' => 'Kelas', 'count' => Classroom::query()->where('major_id', $record->getKey())->count()],
                ['label' => 'Siswa', 'count' => Student::query()->where('major_id', $record->getKey())->count()],
                ['label' => 'Mapel', 'count' => AcademicSubject::query()->where('major_id', $record->getKey())->count()],
                ['label' => 'Setting PPDB', 'count' => $this->ppdbJsonReferenceCount('schedule_items', (string) $record->getKey()) + $this->ppdbJsonReferenceCount('re_registration_steps', (string) $record->getKey())],
            ],
            'classrooms' => [
                ['label' => 'Siswa', 'count' => Student::query()->where('classroom_id', $record->getKey())->count()],
                ['label' => 'Jadwal', 'count' => AcademicSchedule::query()->where('classroom_id', $record->getKey())->count()],
                ['label' => 'Presensi', 'count' => AcademicAttendance::query()->where('classroom_id', $record->getKey())->count()],
                ['label' => 'Tugas', 'count' => AcademicAssignment::query()->where('classroom_id', $record->getKey())->count()],
                ['label' => 'Rapor', 'count' => AcademicReportCard::query()->where('classroom_id', $record->getKey())->count()],
            ],
            'dorm_rooms' => [
                ['label' => 'Siswa', 'count' => Student::query()->where('dorm_room_id', $record->getKey())->count()],
            ],
            'occupations' => [
                ['label' => 'Orang Tua/Wali', 'count' => ParentProfile::query()->where('occupation_id', $record->getKey())->count()],
            ],
            'student_tags' => [
                ['label' => 'Siswa', 'count' => $record->students()->count()],
            ],
            'inventory_categories' => [
                ['label' => 'Barang Inventaris', 'count' => InventoryItem::query()->where('category_id', $record->getKey())->count()],
            ],
            'announcement_templates' => [
                ['label' => 'Pengumuman', 'count' => Announcement::query()->where('template_id', $record->getKey())->count()],
            ],
            default => [],
        };

        return collect($rows)
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function normalizeAttributes(string $sectionKey, array $attributes): array
    {
        $payload = [];

        foreach (MasterDataRegistry::section($sectionKey)['fields'] as $field) {
            $name = $field['name'];
            $value = $attributes[$name] ?? ($field['default'] ?? null);

            $payload[$name] = match ($field['type']) {
                'checkbox' => (bool) $value,
                'number' => blank($value) ? ($field['default'] ?? null) : (int) $value,
                default => blank($value) && ! ($field['required'] ?? false) ? null : $value,
            };
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function guardBeforeSave(string $sectionKey, Model $record, array $payload): void
    {
        if ($sectionKey === 'academic_years') {
            $this->ensureDateRange($payload);
            $this->ensureAtLeastOneActive($record, $payload, 'Tahun ajaran aktif minimal satu.');
        }

        if ($sectionKey === 'institutions') {
            $this->ensureAtLeastOneActive($record, $payload, 'Instansi aktif minimal satu.');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function ensureDateRange(array $payload): void
    {
        $startDate = filled($payload['start_date'] ?? null) ? Carbon::parse((string) $payload['start_date']) : null;
        $endDate = filled($payload['end_date'] ?? null) ? Carbon::parse((string) $payload['end_date']) : null;

        if ($startDate && $endDate && $endDate->lt($startDate)) {
            throw ValidationException::withMessages([
                'form.end_date' => 'Tanggal selesai harus sesudah tanggal mulai.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function ensureAtLeastOneActive(Model $record, array $payload, string $message): void
    {
        if ((bool) ($payload['is_active'] ?? false)) {
            return;
        }

        $activeExists = $record::query()
            ->where('is_active', true)
            ->when($record->exists, fn ($query) => $query->whereKeyNot($record->getKey()))
            ->exists();

        if (! $activeExists) {
            throw ValidationException::withMessages([
                'form.is_active' => $message,
            ]);
        }
    }

    protected function ppdbJsonReferenceCount(string $column, string $id): int
    {
        return PpdbWebSetting::query()
            ->whereRaw('CAST('.$column.' AS TEXT) LIKE ?', ['%'.$id.'%'])
            ->count();
    }
}
