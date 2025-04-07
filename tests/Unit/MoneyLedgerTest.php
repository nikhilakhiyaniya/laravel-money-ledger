<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger\Tests\Unit;

use NikhilAkhiyaniya\MoneyLedger\Exceptions\InsufficientFundsException;
use NikhilAkhiyaniya\MoneyLedger\Exceptions\UnbalancedLedgerException;
use NikhilAkhiyaniya\MoneyLedger\LedgerEngine;
use NikhilAkhiyaniya\MoneyLedger\LedgerEntry;
use NikhilAkhiyaniya\MoneyLedger\Money;
use PHPUnit\Framework\TestCase;

class MoneyLedgerTest extends TestCase
{
    public function test_allocates_remainder_without_losing_minor_units(): void
    {
        $total = Money::of(100, 'INR');
        $parts = $total->allocate([1, 1, 1]);

        $this->assertSame(34, $parts[0]->amount);
        $this->assertSame(33, $parts[1]->amount);
        $this->assertSame(33, $parts[2]->amount);
        $this->assertSame(100, $parts[0]->amount + $parts[1]->amount + $parts[2]->amount);
    }

    public function test_posts_balanced_double_entry_transfer(): void
    {
        $engine = new LedgerEngine();

        $engine->post([
            new LedgerEntry('system:escrow', LedgerEntry::DEBIT, Money::of(5000, 'INR'), 'topup-1'),
            new LedgerEntry('wallet:user_1', LedgerEntry::CREDIT, Money::of(5000, 'INR'), 'topup-1'),
        ]);

        $engine->post([
            new LedgerEntry('wallet:user_1', LedgerEntry::DEBIT, Money::of(1500, 'INR'), 'order-9'),
            new LedgerEntry('wallet:merchant_4', LedgerEntry::CREDIT, Money::of(1500, 'INR'), 'order-9'),
        ]);

        $this->assertSame(3500, $engine->balanceOf('wallet:user_1')->amount);
        $this->assertSame(1500, $engine->balanceOf('wallet:merchant_4')->amount);
    }

    public function test_rejects_unbalanced_entries(): void
    {
        $engine = new LedgerEngine();

        $this->expectException(UnbalancedLedgerException::class);
        $engine->post([
            new LedgerEntry('system:escrow', LedgerEntry::DEBIT, Money::of(500, 'INR')),
            new LedgerEntry('wallet:user_1', LedgerEntry::CREDIT, Money::of(400, 'INR')),
        ]);
    }

    public function test_prevents_wallet_overdraft_when_disabled(): void
    {
        $engine = new LedgerEngine(allowOverdraft: false);

        $this->expectException(InsufficientFundsException::class);
        $engine->post([
            new LedgerEntry('wallet:user_1', LedgerEntry::DEBIT, Money::of(100, 'INR')),
            new LedgerEntry('wallet:merchant_1', LedgerEntry::CREDIT, Money::of(100, 'INR')),
        ]);
    }
}
