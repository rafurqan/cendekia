<?php

namespace App\Livewire\Settings;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Services\MasterDataService;
use App\Support\MasterData\MasterDataRegistry;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class MasterDataIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $section = '';

    public string $search = '';

    public bool $canUpdate = false;

    public bool $showFormModal = false;

    public ?string $editingId = null;

    public array $form = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $modalRecordLabel = null;

    public string $modalRecordMeta = '';

    public bool $showDeleteModal = false;

    public ?string $deleteId = null;

    public array $deleteResolution = [];

    public ?string $deleteRecordLabel = null;

    public function mount(): void
    {
        Gate::authorize(PermissionName::SettingsView->value);

        $this->initializePerPage();
        $this->canUpdate = Gate::allows(PermissionName::SettingsUpdate->value);
        $this->section = $this->requestedSection();
        $this->resetForm();
    }

    public function render(): View
    {
        $currentSection = $this->currentSection();
        $modelClass = $currentSection['model'];

        /** @var Builder $query */
        $query = $modelClass::query();

        if ($this->section === 'classrooms') {
            $query->with(['academicYear', 'gradeLevel', 'major']);
        }

        $query
            ->when($this->search !== '', function (Builder $builder) use ($currentSection): void {
                $builder->where(function (Builder $searchQuery) use ($currentSection): void {
                    foreach ($currentSection['search_columns'] as $index => $column) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $searchQuery->{$method}($column, 'like', '%'.$this->search.'%');
                    }
                });
            })
            ->orderByDesc('is_active');

        foreach ($currentSection['order_by'] as [$column, $direction]) {
            $query->orderBy($column, $direction);
        }

        $sectionGroups = $this->sectionGroups();

        return view('livewire.settings.master-data-index', [
            'sectionGroups' => $sectionGroups,
            'currentGroupSections' => $sectionGroups[$currentSection['group']] ?? [],
            'currentSection' => $currentSection,
            'fieldOptions' => $this->fieldOptions(),
            'records' => $query->paginate($this->perPage),
            'perPageOptions' => $this->perPageOptions(),
            'sectionCount' => count(MasterDataRegistry::sections()),
        ]);
    }

    public function openCreateModal(): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $this->editingId = null;
        $this->resetForm();
        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function openEditModal(string $recordId): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $this->editingId = $recordId;
        $this->fillFormFromRecord($this->resolveRecord($recordId));
        $this->showFormModal = true;
        $this->resetErrorBag();
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editingId = null;
        $this->resetForm();
        $this->resetErrorBag();
    }

    public function save(MasterDataService $service): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $validated = $this->validate($this->rules(), [], $this->validationAttributes())['form'];
        $isEditing = $this->isEditing();

        $service->save($this->section, $validated, $this->editingId);

        $this->closeFormModal();
        $this->flashSuccess($isEditing
            ? $this->currentSection()['label'].' berhasil diperbarui.'
            : $this->currentSection()['label'].' berhasil ditambahkan.');
        $this->resetPage();
    }

    public function toggleStatus(string $recordId, MasterDataService $service): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $record = $this->resolveRecord($recordId);
        $payload = $this->payloadFromRecord($record);
        $payload['is_active'] = ! (bool) $record->getAttribute('is_active');

        try {
            $updatedRecord = $service->save($this->section, $payload, $recordId);
        } catch (ValidationException $exception) {
            $this->flashError($this->firstValidationMessage($exception, 'Status master data tidak bisa diubah.'));

            return;
        }

        $this->flashSuccess($this->currentSection()['label'].' berhasil '.($updatedRecord->getAttribute('is_active') ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function confirmDelete(string $recordId, MasterDataService $service): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $record = $this->resolveRecord($recordId);

        $this->deleteId = $recordId;
        $this->deleteRecordLabel = $service->recordLabel($this->section, $record);
        $this->deleteResolution = $service->deleteResolution($this->section, $record);
        $this->showDeleteModal = true;
        $this->resetErrorBag('delete');
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteId = null;
        $this->deleteResolution = [];
        $this->deleteRecordLabel = null;
        $this->resetErrorBag('delete');
    }

    public function deleteRecord(MasterDataService $service): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $recordId = (string) $this->deleteId;
        $service->delete($this->section, $recordId);

        $this->flashSuccess($this->currentSection()['label'].' berhasil dihapus.');
        $this->cancelDelete();
        $this->resetPage();
    }

    public function formModalTitle(): string
    {
        return $this->isEditing()
            ? 'Edit '.$this->currentSection()['label']
            : 'Tambah '.$this->currentSection()['label'];
    }

    public function formModalDescription(): string
    {
        return $this->isEditing()
            ? 'Perbarui record yang dipilih tanpa keluar dari daftar master data.'
            : 'Tambahkan record baru dari popup agar alur create tetap ringkas.';
    }

    public function formSubmitLabel(): string
    {
        return $this->isEditing()
            ? 'Simpan Perubahan'
            : 'Simpan Data';
    }

    public function formSubmitLoadingLabel(): string
    {
        return $this->isEditing()
            ? 'Menyimpan perubahan...'
            : 'Menyimpan data baru...';
    }

    public function recordLabel(Model $record): string
    {
        return app(MasterDataService::class)->recordLabel($this->section, $record);
    }

    public function recordMeta(Model $record): string
    {
        return app(MasterDataService::class)->recordMeta($this->section, $record);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        $modelClass = $this->currentSection()['model'];
        $rules = [];

        foreach ($this->currentSection()['fields'] as $field) {
            $fieldRules = [($field['required'] ?? false) ? 'required' : 'nullable'];

            $fieldRules = [
                ...$fieldRules,
                ...match ($field['type']) {
                    'checkbox' => ['boolean'],
                    'number' => array_filter(['integer', isset($field['min']) ? 'min:'.$field['min'] : null]),
                    'date' => ['date'],
                    'select' => [Rule::exists($field['related_model'], 'id')],
                    'textarea', 'text' => array_filter(['string', isset($field['max']) ? 'max:'.$field['max'] : null]),
                    default => ['string'],
                },
            ];

            if ($field['unique'] ?? false) {
                $fieldRules[] = Rule::unique($modelClass, $field['name'])->ignore($this->editingId);
            }

            $rules['form.'.$field['name']] = $fieldRules;
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    protected function validationAttributes(): array
    {
        return collect($this->currentSection()['fields'])
            ->mapWithKeys(fn (array $field): array => ['form.'.$field['name'] => strtolower($field['label'])])
            ->all();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function sectionGroups(): array
    {
        return collect(MasterDataRegistry::sections())
            ->groupBy('group', true)
            ->map(fn (Collection $sections): array => $sections->all())
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentSection(): array
    {
        return MasterDataRegistry::section($this->section);
    }

    protected function requestedSection(): string
    {
        $requested = (string) request()->query('section', '');

        if ($requested !== '') {
            try {
                MasterDataRegistry::section($requested);

                return $requested;
            } catch (\InvalidArgumentException) {
            }
        }

        return MasterDataRegistry::defaultSection();
    }

    protected function isEditing(): bool
    {
        return filled($this->editingId);
    }

    protected function resolveRecord(string $recordId): Model
    {
        $modelClass = $this->currentSection()['model'];

        /** @var Model $record */
        $record = $modelClass::query()->findOrFail($recordId);

        if ($this->section === 'classrooms') {
            $record->loadMissing(['academicYear', 'gradeLevel', 'major']);
        }

        return $record;
    }

    protected function fillFormFromRecord(Model $record): void
    {
        $this->form = collect($this->currentSection()['fields'])
            ->mapWithKeys(function (array $field) use ($record): array {
                $value = $record->getAttribute($field['name']);

                if ($field['type'] === 'checkbox') {
                    return [$field['name'] => (bool) $value];
                }

                if ($field['type'] === 'number') {
                    return [$field['name'] => $value];
                }

                if ($field['type'] === 'date') {
                    return [$field['name'] => $value?->format('Y-m-d') ?? ''];
                }

                return [$field['name'] => $value ?? ''];
            })
            ->all();

        $service = app(MasterDataService::class);
        $this->modalRecordLabel = $service->recordLabel($this->section, $record);
        $this->modalRecordMeta = $service->recordMeta($this->section, $record);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payloadFromRecord(Model $record): array
    {
        return collect($this->currentSection()['fields'])
            ->mapWithKeys(function (array $field) use ($record): array {
                $value = $record->getAttribute($field['name']);

                if ($field['type'] === 'checkbox') {
                    return [$field['name'] => (bool) $value];
                }

                if ($field['type'] === 'date') {
                    return [$field['name'] => $value?->format('Y-m-d')];
                }

                return [$field['name'] => $value];
            })
            ->all();
    }

    protected function resetForm(): void
    {
        $this->form = collect($this->currentSection()['fields'])
            ->mapWithKeys(function (array $field): array {
                if (array_key_exists('default', $field)) {
                    return [$field['name'] => $field['default']];
                }

                return [$field['name'] => match ($field['type']) {
                    'checkbox' => false,
                    'number', 'date', 'select', 'text', 'textarea' => '',
                    default => '',
                }];
            })
            ->all();

        $this->modalRecordLabel = null;
        $this->modalRecordMeta = '';
    }

    /**
     * @return array<string, Collection<int, object>>
     */
    protected function fieldOptions(): array
    {
        if ($this->section !== 'classrooms') {
            return [];
        }

        return [
            'academic_year_id' => MasterDataSelectOptions::forQuery(
                AcademicYear::query(),
                $this->form['academic_year_id'] ?? null,
                [['start_date', 'desc']],
            ),
            'grade_level_id' => MasterDataSelectOptions::forQuery(
                GradeLevel::query(),
                $this->form['grade_level_id'] ?? null,
                [['sort_order', 'asc'], ['name', 'asc']],
            ),
            'major_id' => MasterDataSelectOptions::forQuery(
                Major::query(),
                $this->form['major_id'] ?? null,
                [['sort_order', 'asc'], ['name', 'asc']],
            ),
        ];
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }

    protected function flashError(string $message): void
    {
        $this->bannerStyle = 'danger';
        $this->bannerMessage = $message;
    }

    protected function firstValidationMessage(ValidationException $exception, string $fallback): string
    {
        return collect($exception->errors())
            ->flatten()
            ->map(fn ($message): string => (string) $message)
            ->first() ?? $fallback;
    }
}
