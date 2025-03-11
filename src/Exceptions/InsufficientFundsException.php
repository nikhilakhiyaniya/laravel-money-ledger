<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger\Exceptions;

use RuntimeException;

class InsufficientFundsException extends RuntimeException
{
    public static function forAccount(string $accountId, int $balance, int $requested): self
    {
        return new self("Account [{$accountId}] has balance {$balance}, cannot debit {$requested}.");
    }
}
