<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger\Exceptions;

use DomainException;

class UnbalancedLedgerException extends DomainException
{
    public static function sumsDoNotMatch(int $debits, int $credits): self
    {
        return new self("Double-entry invariant violated: debits ({$debits}) != credits ({$credits}).");
    }
}
