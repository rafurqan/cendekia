<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\Announcement;
use App\Models\AnnouncementTemplate;
use App\Models\StaffInstitution;
use App\Services\AdministrationService;
use App\Support\MasterData\MasterDataSelectOptions;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class AnnouncementsIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showForm = false;

    public ?string $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationAnnouncementsView->value);
        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.administration.announcements-index', [
            'announcements' => Announcement::query()->with(['institution', 'template'])
                ->when($this->search !== '', fn ($builder) => $builder->where('title', 'like', '%'.$this->search.'%'))
                ->when($this->statusFilter !== '', fn ($builder) => $builder->where('status', $this->statusFilter))
                ->latest()->paginate($this->perPage),
            'templates' => MasterDataSelectOptions::forQuery(
                AnnouncementTemplate::query(),
                $this->form['template_id'] ?? null,
                [['name', 'asc']],
            ),
            'institutions' => MasterDataSelectOptions::forQuery(
                StaffInstitution::query(),
                $this->form['institution_id'] ?? null,
            ),
            'statuses' => AdministrationStatus::options([AdministrationStatus::Draft, AdministrationStatus::Published, AdministrationStatus::Archived]),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => ['total' => Announcement::query()->count(), 'published' => Announcement::query()->where('status', AdministrationStatus::Published->value)->count(), 'draft' => Announcement::query()->where('status', AdministrationStatus::Draft->value)->count(), 'templates' => AnnouncementTemplate::query()->count()],
        ]);
    }

    public function create(): void
    {
        Gate::authorize(PermissionName::AdministrationAnnouncementsManage->value);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationAnnouncementsManage->value);
        $announcement = Announcement::query()->findOrFail($id);
        $this->editingId = $announcement->id;
        $this->form = ['institution_id' => $announcement->institution_id, 'template_id' => $announcement->template_id, 'title' => $announcement->title, 'body' => $announcement->body, 'status' => $announcement->status->value, 'priority' => $announcement->priority, 'recipient_type' => $announcement->recipient_type];
        $this->showForm = true;
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationAnnouncementsManage->value);
        $validated = $this->validate()['form'];
        $service->upsertAnnouncement($validated, $this->editingId ? Announcement::query()->findOrFail($this->editingId) : null);
        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationAnnouncementsManage->value);
        Announcement::query()->findOrFail($id)->delete();
    }

    protected function rules(): array
    {
        return ['form.institution_id' => ['nullable', 'exists:staff_institutions,id'], 'form.template_id' => ['nullable', 'exists:announcement_templates,id'], 'form.title' => ['required', 'string', 'max:255'], 'form.body' => ['required', 'string'], 'form.status' => ['required', 'string'], 'form.priority' => ['required', 'string', 'max:50'], 'form.recipient_type' => ['required', 'string', 'max:50']];
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['institution_id' => '', 'template_id' => '', 'title' => '', 'body' => '', 'status' => AdministrationStatus::Draft->value, 'priority' => 'normal', 'recipient_type' => 'all'];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }
}
