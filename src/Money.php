<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger;

use InvalidArgumentException;
use NikhilAkhiyaniya\MoneyLedger\Exceptions\CurrencyMismatchException;

final class Money
{
    public readonly string $currency;

    public function __construct(
        public readonly int $amount,
        string $currency = 'INR',
    ) {
        $normalized = strtoupper(trim($currency));
        if (strlen($normalized) !== 3) {
            throw new InvalidArgumentException("Invalid ISO currency code [{$currency}].");
        }
        $this->currency = $normalized;
    }

    public static function of(int $minorUnits, string $currency = 'INR'): self
    {
        return new self($minorUnits, $currency);
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->amount + $other->amount, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);
        return new self($this->amount - $other->amount, $this->currency);
    }

    /**
     * Allocate amount across ratios without losing remainder minor units.
     *
     * @param non-empty-array<int, int> $ratios
     * @return array<int, self>
     */
    public function allocate(array $ratios): array
    {
        $totalRatio = array_sum($ratios);
        if ($totalRatio <= 0) {
            throw new InvalidArgumentException('Allocation ratios must sum to a positive integer.');
        }

        $remainder = $this->amount;
        $results = [];

        foreach ($ratios as $index => $ratio) {
            if ($ratio < 0) {
                throw new InvalidArgumentException('Allocation ratios cannot be negative.');
            }
            $share = intdiv($this->amount * $ratio, $totalRatio);
            $results[$index] = $share;
            $remainder -= $share;
        }

        $keys = array_keys($results);
        $i = 0;
        while ($remainder > 0) {
            $results[$keys[$i % count($keys)]]++;
            $remainder--;
            $i++;
        }

        return array_map(fn (int $val): self => new self($val, $this->currency), $results);
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->amount === $other->amount;
    }

    public function format(): string
    {
        return sprintf('%s %.2f', $this->currency, $this->amount / 100);
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw CurrencyMismatchException::between($this->currency, $other->currency);
        }
    }
}
