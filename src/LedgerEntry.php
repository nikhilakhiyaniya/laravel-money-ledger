<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger;

use InvalidArgumentException;

final class LedgerEntry
{
    public const DEBIT = 'debit';
    public const CREDIT = 'credit';

    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $accountId,
        public readonly string $direction,
        public readonly Money $money,
        public readonly string $reference = '',
        public readonly array $metadata = [],
    ) {
        if (!in_array($direction, [self::DEBIT, self::CREDIT], true)) {
            throw new InvalidArgumentException("Invalid ledger direction [{$direction}].");
        }
        if ($money->amount <= 0) {
            throw new InvalidArgumentException('Ledger entry amount must be strictly positive.');
        }
    }
}
