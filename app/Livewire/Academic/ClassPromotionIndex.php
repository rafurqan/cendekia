<?php

namespace App\Livewire\Academic;

use App\Enums\PermissionName;
use App\Models\AcademicPeriod;
use App\Models\Classroom;
use App\Services\ClassPromotionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ClassPromotionIndex extends Component
{
    public string $sourcePeriodId = '';

    public string $targetPeriodId = '';

    public array $previewRows = [];

    public array $decisions = [];

    public array $result = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AcademicView->value);

        $periods = AcademicPeriod::query()->orderByDesc('start_date')->get();
        $this->sourcePeriodId = (string) ($periods->firstWhere('is_active', true)?->id ?? $periods->first()?->id ?? '');
        $this->targetPeriodId = (string) ($periods->first(fn (AcademicPeriod $period): bool => $period->id !== $this->sourcePeriodId)?->id ?? '');
    }

    public function render(): View
    {
        return view('livewire.academic.class-promotion-index', [
            'periods' => AcademicPeriod::query()->with(['institution', 'academicYear', 'academicTerm', 'curriculum'])->orderByDesc('start_date')->get(),
            'targetClassrooms' => $this->targetClassrooms(),
        ]);
    }

    public function preview(ClassPromotionService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->validatePeriods();

        $this->previewRows = $service->preview($this->sourcePeriodId, $this->targetPeriodId)->all();
        $this->decisions = collect($this->previewRows)
            ->mapWithKeys(fn (array $row): array => [
                $row['source_enrollment_id'] => [
                    'decision' => $row['decision'],
                    'target_classroom_id' => $row['target_classroom_id'],
                ],
            ])
            ->all();
        $this->result = [];
        $this->flashSuccess('Preview promosi berhasil dibuat. Periksa tujuan kelas sebelum commit.');
    }

    public function commit(ClassPromotionService $service): void
    {
        Gate::authorize(PermissionName::AcademicManage->value);

        $this->validatePeriods();

        $this->result = $service->commit($this->sourcePeriodId, $this->targetPeriodId, $this->decisions);
        $this->previewRows = $service->preview($this->sourcePeriodId, $this->targetPeriodId)->all();
        $this->flashSuccess('Promosi kelas selesai dijalankan secara idempotent.');
    }

    public function updatedSourcePeriodId(): void
    {
        $this->clearPreview();
    }

    public function updatedTargetPeriodId(): void
    {
        $this->clearPreview();
    }

    protected function validatePeriods(): void
    {
        $this->validate([
            'sourcePeriodId' => ['required', 'uuid', 'exists:academic_periods,id'],
            'targetPeriodId' => ['required', 'uuid', 'exists:academic_periods,id', 'different:sourcePeriodId'],
        ], [], [
            'sourcePeriodId' => 'periode asal',
            'targetPeriodId' => 'periode tujuan',
        ]);
    }

    protected function targetClassrooms(): Collection
    {
        if ($this->targetPeriodId === '') {
            return collect();
        }

        return Classroom::query()
            ->with(['gradeLevel', 'major'])
            ->where('academic_period_id', $this->targetPeriodId)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    protected function clearPreview(): void
    {
        $this->previewRows = [];
        $this->decisions = [];
        $this->result = [];
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
