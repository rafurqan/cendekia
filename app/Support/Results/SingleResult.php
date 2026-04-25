<?php

namespace App\Support\Results;

/**
 * @template TValue
 */
class SingleResult
{
    /**
     * @param  TValue|null  $data
     */
    public function __construct(
        protected readonly mixed $data,
    ) {}

    /**
     * @template TNewValue
     *
     * @param  TNewValue|null  $data
     * @return self<TNewValue>
     */
    public static function from(mixed $data): self
    {
        return new self($data);
    }

    /**
     * @return TValue|null
     */
    public function data(): mixed
    {
        return $this->data;
    }

    public function found(): bool
    {
        return $this->data !== null;
    }
}
