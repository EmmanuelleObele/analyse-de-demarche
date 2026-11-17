<?php

namespace App\ExpertSystem;

class WorkingMemory
{
    /**
     * @param  array<string, mixed>  $facts
     */
    public function __construct(private array $facts = []) {}

    public function assert(string $code, mixed $value): void
    {
        $this->facts[$code] = $value;
    }

    public function has(string $code): bool
    {
        return array_key_exists($code, $this->facts);
    }

    public function value(string $code, mixed $default = null): mixed
    {
        return $this->facts[$code] ?? $default;
    }

    public function equals(string $code, mixed $expected): bool
    {
        if (! $this->has($code)) {
            return false;
        }

        return $this->facts[$code] === $expected;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->facts;
    }
}
