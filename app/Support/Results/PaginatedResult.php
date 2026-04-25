<?php

namespace App\Support\Results;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * @template TItem
 */
class PaginatedResult
{
    /**
     * @param  LengthAwarePaginator<TItem>  $paginator
     */
    public function __construct(
        protected readonly LengthAwarePaginator $paginator,
    ) {}

    /**
     * @template TNewItem
     *
     * @param  LengthAwarePaginator<TNewItem>  $paginator
     * @return self<TNewItem>
     */
    public static function fromPaginator(LengthAwarePaginator $paginator): self
    {
        return new self($paginator);
    }

    /**
     * @return Collection<int, TItem>
     */
    public function items(): Collection
    {
        return $this->paginator->getCollection();
    }

    public function total(): int
    {
        return $this->paginator->total();
    }

    public function perPage(): int
    {
        return $this->paginator->perPage();
    }

    public function currentPage(): int
    {
        return $this->paginator->currentPage();
    }

    public function lastPage(): int
    {
        return $this->paginator->lastPage();
    }

    public function from(): ?int
    {
        return $this->paginator->firstItem();
    }

    public function to(): ?int
    {
        return $this->paginator->lastItem();
    }

    public function paginator(): LengthAwarePaginator
    {
        return $this->paginator;
    }

    /**
     * @return array<string, int|null>
     */
    public function meta(): array
    {
        return [
            'total' => $this->total(),
            'per_page' => $this->perPage(),
            'current_page' => $this->currentPage(),
            'last_page' => $this->lastPage(),
            'from' => $this->from(),
            'to' => $this->to(),
        ];
    }
}
