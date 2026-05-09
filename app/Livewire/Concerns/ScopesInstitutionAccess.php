<?php

namespace App\Livewire\Concerns;

use App\Models\StaffInstitution;
use App\Services\RecordAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

trait ScopesInstitutionAccess
{
    protected const NO_ACCESS_INSTITUTION_ID = '00000000-0000-0000-0000-000000000000';

    protected function canSeeAllInstitutions(): bool
    {
        return app(RecordAccessService::class)->isPlatformAdmin(Auth::user());
    }

    protected function currentUserInstitutionId(): ?string
    {
        return app(RecordAccessService::class)->userInstitutionId(Auth::user());
    }

    protected function effectiveInstitutionFilter(string $requestedInstitutionId = ''): string
    {
        if ($this->canSeeAllInstitutions()) {
            return $requestedInstitutionId;
        }

        return $this->currentUserInstitutionId() ?? self::NO_ACCESS_INSTITUTION_ID;
    }

    protected function canAccessInstitutionId(?string $institutionId): bool
    {
        return app(RecordAccessService::class)->canAccessInstitution(Auth::user(), $institutionId);
    }

    /**
     * @return Collection<int, StaffInstitution>
     */
    protected function institutionOptions(): Collection
    {
        return StaffInstitution::query()
            ->active()
            ->when(
                ! $this->canSeeAllInstitutions(),
                fn (Builder $query) => $query->whereKey($this->currentUserInstitutionId() ?? self::NO_ACCESS_INSTITUTION_ID),
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    protected function applyInstitutionScope(Builder $query, string $requestedInstitutionId = ''): Builder
    {
        $institutionId = $this->effectiveInstitutionFilter($requestedInstitutionId);

        return $query->when($institutionId !== '', fn (Builder $query) => $query->where('institution_id', $institutionId));
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function institutionScopedCount(string $modelClass, ?callable $callback = null): int
    {
        $query = $this->applyInstitutionScope($modelClass::query());

        if ($callback) {
            $callback($query);
        }

        return $query->count();
    }
}
