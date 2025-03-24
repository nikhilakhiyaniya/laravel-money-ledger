<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger;

use InvalidArgumentException;
use NikhilAkhiyaniya\MoneyLedger\Exceptions\CurrencyMismatchException;
use NikhilAkhiyaniya\MoneyLedger\Exceptions\InsufficientFundsException;
use NikhilAkhiyaniya\MoneyLedger\Exceptions\UnbalancedLedgerException;

final class LedgerEngine
{
    /** @var array<string, int> */
    private array $balances = [];

    /** @var array<string, string> */
    private array $currencies = [];

    /** @var list<LedgerEntry> */
    private array $journal = [];

    public function __construct(
        private readonly bool $allowOverdraft = false,
    ) {
    }

    /**
     * Post an atomic double-entry batch where total debits equal total credits.
     *
     * @param non-empty-list<LedgerEntry> $entries
     */
    public function post(array $entries): void
    {
        if ($entries === []) {
            throw new InvalidArgumentException('Cannot post an empty ledger transaction.');
        }

        $currency = $entries[0]->money->currency;
        $debitSum = 0;
        $creditSum = 0;
        $deltas = [];

        foreach ($entries as $entry) {
            if ($entry->money->currency !== $currency) {
                throw CurrencyMismatchException::between($currency, $entry->money->currency);
            }
            if (isset($this->currencies[$entry->accountId]) && $this->currencies[$entry->accountId] !== $currency) {
                throw CurrencyMismatchException::between($this->currencies[$entry->accountId], $currency);
            }

            if ($entry->direction === LedgerEntry::CREDIT) {
                $creditSum += $entry->money->amount;
                $deltas[$entry->accountId] = ($deltas[$entry->accountId] ?? 0) + $entry->money->amount;
            } else {
                $debitSum += $entry->money->amount;
                $deltas[$entry->accountId] = ($deltas[$entry->accountId] ?? 0) - $entry->money->amount;
            }
        }

        if ($debitSum !== $creditSum) {
            throw UnbalancedLedgerException::sumsDoNotMatch($debitSum, $creditSum);
        }

        if (!$this->allowOverdraft) {
            foreach ($deltas as $accountId => $delta) {
                $current = $this->balances[$accountId] ?? 0;
                if ($current + $delta < 0 && str_starts_with($accountId, 'wallet:')) {
                    throw InsufficientFundsException::forAccount($accountId, $current, abs($delta));
                }
            }
        }

        foreach ($deltas as $accountId => $delta) {
            $this->currencies[$accountId] = $currency;
            $this->balances[$accountId] = ($this->balances[$accountId] ?? 0) + $delta;
        }

        foreach ($entries as $entry) {
            $this->journal[] = $entry;
        }
    }

    public function balanceOf(string $accountId, string $defaultCurrency = 'INR'): Money
    {
        return new Money(
            $this->balances[$accountId] ?? 0,
            $this->currencies[$accountId] ?? $defaultCurrency
        );
    }

    /** @return list<LedgerEntry> */
    public function journal(): array
    {
        return $this->journal;
    }
}
