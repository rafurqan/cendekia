<?php

namespace App\Livewire\AuditLogs;

use App\Enums\PermissionName;
use App\Livewire\Concerns\InteractsWithPerPage;
use App\Repositories\AuditLogRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use InteractsWithPerPage;
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public function mount(): void
    {
        Gate::authorize(PermissionName::AuditLogsView->value);

        $this->initializePerPage();
    }

    public function render(): View
    {
        $repository = app(AuditLogRepository::class);
        $auditLogResult = $repository->paginateForIndex(
            search: $this->search,
            category: $this->categoryFilter,
            page: $this->getPage(),
            perPage: $this->perPage,
        );

        return view('livewire.audit-logs.index', [
            'auditLogResult' => $auditLogResult,
            'perPageOptions' => $this->perPageOptions(),
            'categoryOptions' => $repository->categoryOptions()->whenEmpty(fn ($options) => collect(['access', 'auth'])),
        ]);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }
}
