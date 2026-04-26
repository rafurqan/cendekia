<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\GuestBook;
use App\Models\StaffInstitution;
use App\Services\AdministrationService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class GuestBooksIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationGuestBooksView->value);
        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.administration.guest-books-index', [
            'guestBooks' => GuestBook::query()->with('institution')
                ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('pic_name', 'like', '%'.$this->search.'%')->orWhere('purpose', 'like', '%'.$this->search.'%')->orWhere('institution_origin', 'like', '%'.$this->search.'%')))
                ->latest('visit_date')
                ->paginate($this->perPage),
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->form['institution_id'] ?? null,
            ),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => ['total' => GuestBook::query()->count(), 'today' => GuestBook::query()->whereDate('visit_date', now()->toDateString())->count(), 'open' => GuestBook::query()->where('status', AdministrationStatus::Open->value)->count(), 'visitors' => GuestBook::query()->sum('guest_count')],
        ]);
    }

    public function create(): void
    {
        Gate::authorize(PermissionName::AdministrationGuestBooksManage->value);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationGuestBooksManage->value);
        $guestBook = GuestBook::query()->findOrFail($id);
        $this->editingId = $guestBook->id;
        $this->form = ['institution_id' => $guestBook->institution_id, 'visit_date' => $guestBook->visit_date?->format('Y-m-d'), 'pic_name' => $guestBook->pic_name, 'phone' => $guestBook->phone, 'institution_origin' => $guestBook->institution_origin, 'purpose' => $guestBook->purpose, 'guest_count' => $guestBook->guest_count, 'status' => $guestBook->status->value, 'notes' => $guestBook->notes];
        $this->showForm = true;
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationGuestBooksManage->value);
        $validated = $this->validate()['form'];
        $service->upsertGuestBook($validated, $this->editingId ? GuestBook::query()->findOrFail($this->editingId) : null);
        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationGuestBooksManage->value);
        GuestBook::query()->findOrFail($id)->delete();
    }

    protected function rules(): array
    {
        return ['form.institution_id' => ['nullable', 'exists:staff_institutions,id'], 'form.visit_date' => ['required', 'date'], 'form.pic_name' => ['required', 'string', 'max:255'], 'form.phone' => ['nullable', 'string', 'max:50'], 'form.institution_origin' => ['nullable', 'string', 'max:255'], 'form.purpose' => ['required', 'string', 'max:255'], 'form.guest_count' => ['required', 'integer', 'min:1'], 'form.status' => ['required', 'string'], 'form.notes' => ['nullable', 'string']];
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['institution_id' => '', 'visit_date' => now()->format('Y-m-d'), 'pic_name' => '', 'phone' => '', 'institution_origin' => '', 'purpose' => '', 'guest_count' => 1, 'status' => AdministrationStatus::Open->value, 'notes' => ''];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
