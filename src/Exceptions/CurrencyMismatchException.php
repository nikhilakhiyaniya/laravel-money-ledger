<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger\Exceptions;

use InvalidArgumentException;

class CurrencyMismatchException extends InvalidArgumentException
{
    public static function between(string $expected, string $actual): self
    {
        return new self("Currency mismatch: expected [{$expected}], got [{$actual}].");
    }
}
