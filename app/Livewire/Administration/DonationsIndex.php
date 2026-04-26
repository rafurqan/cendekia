<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\DonationProgram;
use App\Models\StaffInstitution;
use App\Services\AdministrationService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class DonationsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationDonationsView->value);
        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.administration.donations-index', [
            'programs' => DonationProgram::query()->with('institution')->when($this->search !== '', fn ($builder) => $builder->where('title', 'like', '%'.$this->search.'%'))->latest()->paginate($this->perPage),
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->form['institution_id'] ?? null,
            ),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => ['total' => DonationProgram::query()->count(), 'active' => DonationProgram::query()->where('status', AdministrationStatus::Active->value)->count(), 'target' => DonationProgram::query()->sum('target_amount'), 'collected' => DonationProgram::query()->sum('collected_amount')],
        ]);
    }

    public function create(): void
    {
        Gate::authorize(PermissionName::AdministrationDonationsManage->value);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationDonationsManage->value);
        $program = DonationProgram::query()->findOrFail($id);
        $this->editingId = $program->id;
        $this->form = ['institution_id' => $program->institution_id, 'title' => $program->title, 'description' => $program->description, 'target_amount' => (string) $program->target_amount, 'collected_amount' => (string) $program->collected_amount, 'start_date' => $program->start_date?->format('Y-m-d'), 'end_date' => $program->end_date?->format('Y-m-d'), 'status' => $program->status->value, 'nominal_options' => implode(',', $program->nominal_options ?? [])];
        $this->showForm = true;
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationDonationsManage->value);
        $validated = $this->validate()['form'];
        $validated['nominal_options'] = collect(explode(',', (string) $validated['nominal_options']))->map(fn ($item) => trim($item))->filter()->values()->all();
        $service->upsertDonationProgram($validated, $this->editingId ? DonationProgram::query()->findOrFail($this->editingId) : null);
        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationDonationsManage->value);
        DonationProgram::query()->findOrFail($id)->delete();
    }

    protected function rules(): array
    {
        return ['form.institution_id' => ['nullable', 'exists:staff_institutions,id'], 'form.title' => ['required', 'string', 'max:255'], 'form.description' => ['nullable', 'string'], 'form.target_amount' => ['required', 'numeric', 'min:0'], 'form.collected_amount' => ['required', 'numeric', 'min:0'], 'form.start_date' => ['nullable', 'date'], 'form.end_date' => ['nullable', 'date'], 'form.status' => ['required', 'string'], 'form.nominal_options' => ['nullable', 'string']];
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['institution_id' => '', 'title' => '', 'description' => '', 'target_amount' => 0, 'collected_amount' => 0, 'start_date' => '', 'end_date' => '', 'status' => AdministrationStatus::Draft->value, 'nominal_options' => ''];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
