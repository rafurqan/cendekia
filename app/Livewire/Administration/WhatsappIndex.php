<?php

namespace App\Livewire\Administration;

use App\Enums\AdministrationStatus;
use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Models\WhatsappMessage;
use App\Services\AdministrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class WhatsappIndex extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public bool $showForm = false;

    public ?string $editingId = null;

    public array $form = [];

    public function mount(): void
    {
        Gate::authorize(PermissionName::AdministrationWhatsappView->value);
        $this->initializePerPage();
        $this->resetForm();
    }

    public function render(): View
    {
        return view('livewire.administration.whatsapp-index', [
            'messages' => WhatsappMessage::query()
                ->when($this->search !== '', fn ($builder) => $builder->where(fn ($q) => $q->where('recipient_name', 'like', '%'.$this->search.'%')->orWhere('recipient_phone', 'like', '%'.$this->search.'%')->orWhere('message', 'like', '%'.$this->search.'%')))
                ->latest()
                ->paginate($this->perPage),
            'perPageOptions' => $this->perPageOptions(),
            'stats' => ['total' => WhatsappMessage::query()->count(), 'sent' => WhatsappMessage::query()->where('status', AdministrationStatus::Sent->value)->count(), 'draft' => WhatsappMessage::query()->where('status', AdministrationStatus::Draft->value)->count(), 'failed' => WhatsappMessage::query()->where('status', AdministrationStatus::Failed->value)->count()],
        ]);
    }

    public function create(): void
    {
        Gate::authorize(PermissionName::AdministrationWhatsappManage->value);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationWhatsappManage->value);
        $message = WhatsappMessage::query()->findOrFail($id);
        $this->editingId = $message->id;
        $this->form = ['recipient_name' => $message->recipient_name, 'recipient_phone' => $message->recipient_phone, 'message' => $message->message, 'status' => $message->status->value, 'scheduled_at' => $message->scheduled_at?->format('Y-m-d\TH:i')];
        $this->showForm = true;
    }

    public function save(AdministrationService $service): void
    {
        Gate::authorize(PermissionName::AdministrationWhatsappManage->value);
        $validated = $this->validate()['form'];
        $service->upsertWhatsappMessage($validated, $this->editingId ? WhatsappMessage::query()->findOrFail($this->editingId) : null);
        $this->resetForm();
        $this->showForm = false;
    }

    public function delete(string $id): void
    {
        Gate::authorize(PermissionName::AdministrationWhatsappManage->value);
        WhatsappMessage::query()->findOrFail($id)->delete();
    }

    protected function rules(): array
    {
        return ['form.recipient_name' => ['nullable', 'string', 'max:255'], 'form.recipient_phone' => ['required', 'string', 'max:50'], 'form.message' => ['required', 'string'], 'form.status' => ['required', 'string'], 'form.scheduled_at' => ['nullable', 'date']];
    }

    public function resetForm(): void
    {
        $this->editingId = null;
        $this->form = ['recipient_name' => '', 'recipient_phone' => '', 'message' => '', 'status' => AdministrationStatus::Draft->value, 'scheduled_at' => ''];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }
}
