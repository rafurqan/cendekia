<?php

namespace App\Livewire\Concerns;

use App\Support\Pagination\PaginationDefaults;

trait InteractsWithPerPage
{
    public int $perPage;

    protected function initializePerPage(): void
    {
        $this->perPage = PaginationDefaults::defaultPerPage();
    }

    /**
     * @return array<int, int>
     */
    public function perPageOptions(): array
    {
        return PaginationDefaults::options();
    }

    public function updatingPerPage(): void
    {
        $this->resetPage();
    }
}
