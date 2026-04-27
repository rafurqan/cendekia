<?php

namespace App\Livewire\Settings;

use App\Enums\PermissionName;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\Major;
use App\Services\MasterDataService;
use App\Support\MasterData\MasterDataRegistry;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MasterDataForm extends Component
{
    public string $section;

    public ?string $recordId = null;

    public array $form = [];

    public string $bannerMessage = '';

    public string $bannerStyle = 'success';

    public ?string $recordLabel = null;

    public string $recordMeta = '';

    public function mount(string $section, ?string $recordId = null): void
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        MasterDataRegistry::section($section);

        $this->section = $section;
        $this->recordId = $recordId;

        if ($this->isEditing()) {
            $this->fillFormFromRecord($this->resolveRecord((string) $this->recordId));

            return;
        }

        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.settings.master-data-form', [
            'currentSection' => $this->currentSection(),
            'fieldOptions' => $this->fieldOptions(),
            'deletePolicy' => $this->currentSection()['delete_policy'] ?? 'delete_unused',
            'indexUrl' => $this->indexUrl(),
            'isEditing' => $this->isEditing(),
        ]);
    }

    public function save(MasterDataService $service)
    {
        Gate::authorize(PermissionName::SettingsUpdate->value);

        $validated = $this->validate($this->rules(), [], $this->validationAttributes())['form'];
        $isEditing = $this->isEditing();
        $record = $service->save($this->section, $validated, $this->recordId);
        $message = $isEditing
            ? $this->currentSection()['label'].' berhasil diperbarui.'
            : $this->currentSection()['label'].' berhasil ditambahkan.';

        if (! $isEditing) {
            session()->flash('status', $message);

            return $this->redirectRoute('settings.master-data', [
                'section' => $this->section,
            ], navigate: true);
        }

        $this->recordId = (string) $record->getKey();
        $this->fillFormFromRecord($record);
        $this->resetErrorBag();
        $this->flashSuccess($message);

        return null;
    }

    public function pageHeading(): string
    {
        return $this->isEditing()
            ? 'Edit '.$this->currentSection()['label']
            : 'Tambah '.$this->currentSection()['label'];
    }

    public function pageDescription(): string
    {
        return $this->isEditing()
            ? 'Perbarui data referensi pada halaman edit khusus. Penghapusan tetap dipisah lewat popup konfirmasi di daftar.'
            : 'Tambahkan data referensi dari halaman create khusus. Setelah simpan, Anda kembali ke daftar master data.';
    }

    public function loadingMessage(): string
    {
        return $this->isEditing()
            ? 'Menyimpan perubahan master data...'
            : 'Menyimpan master data baru dan kembali ke daftar...';
    }

    public function flowTitle(): string
    {
        return $this->isEditing()
            ? 'Alur Update'
            : 'Alur Create';
    }

    /**
     * @return array<int, array{title: string, description: string}>
     */
    public function flowSteps(): array
    {
        if ($this->isEditing()) {
            return [
                [
                    'title' => 'Buka record terpilih',
                    'description' => 'Halaman ini hanya mengelola satu record yang dipilih dari daftar.',
                ],
                [
                    'title' => 'Perbarui field',
                    'description' => 'Ubah data yang diperlukan tanpa mencampur form dengan tabel list.',
                ],
                [
                    'title' => 'Simpan perubahan',
                    'description' => 'Setelah simpan, Anda tetap berada di halaman edit record ini.',
                ],
            ];
        }

        return [
            [
                'title' => 'Isi data baru',
                'description' => 'Halaman ini khusus untuk penambahan record baru pada section terpilih.',
            ],
            [
                'title' => 'Simpan record',
                'description' => 'Data tervalidasi lalu disimpan sebagai record master data baru.',
            ],
            [
                'title' => 'Kembali ke daftar',
                'description' => 'Setelah berhasil, Anda diarahkan lagi ke daftar untuk melihat hasil input.',
            ],
        ];
    }

    public function submitLabel(): string
    {
        return $this->isEditing()
            ? 'Simpan Perubahan'
            : 'Simpan dan Kembali';
    }

    public function submitLoadingLabel(): string
    {
        return $this->isEditing()
            ? 'Menyimpan perubahan...'
            : 'Menyimpan dan kembali...';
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
                $fieldRules[] = Rule::unique($modelClass, $field['name'])->ignore($this->recordId);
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
     * @return array<string, mixed>
     */
    protected function currentSection(): array
    {
        return MasterDataRegistry::section($this->section);
    }

    protected function isEditing(): bool
    {
        return filled($this->recordId);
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

        $this->recordLabel = $service->recordLabel($this->section, $record);
        $this->recordMeta = $service->recordMeta($this->section, $record);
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

        $this->recordLabel = null;
        $this->recordMeta = '';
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

    protected function indexUrl(): string
    {
        return route('settings.master-data', ['section' => $this->section]);
    }

    protected function flashSuccess(string $message): void
    {
        $this->bannerStyle = 'success';
        $this->bannerMessage = $message;
    }
}
