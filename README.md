# Laravel Money Ledger

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4.svg)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-10.x%20%7C%2011.x%20%7C%2012.x-FF2D20.svg)](https://laravel.com/)

Financial-grade integer minor-unit Money value objects and an atomic double-entry ledger engine for Laravel wallets, marketplaces, and billing.

## Key Architectural Highlights

- **Zero Floating-Point Drift:** All monetary arithmetic operates strictly in integer minor units (paise/cents).
- **Remainder-Safe Allocation:** Splits amounts across arbitrary ratios without losing a single minor unit.
- **Double-Entry Invariant:** Enforces `sum(debits) === sum(credits)` and matching currencies on every journal posting.
- **Overdraft Protection:** Prevents negative wallet balances atomically before committing entries.

## Architecture & Lifecycle Workflow

```mermaid
flowchart LR
    A["LedgerEntry Batch"] --> B{"Currency
Consistent?"}
    B -- No --> C["CurrencyMismatchException"]
    B -- Yes --> D{"Debits == Credits?"}
    D -- No --> E["UnbalancedLedgerException"]
    D -- Yes --> F{"Wallet Overdraft?"}
    F -- Yes --> G["InsufficientFundsException"]
    F -- No --> H["Commit Atomic Balances & Journal"]
```

## Installation & Setup

```bash
composer require nikhilakhiyaniya/laravel-money-ledger
```

Publish the package configuration:

```bash
php artisan vendor:publish --tag="money-ledger-config"
```

## Quick Start

```php
use NikhilAkhiyaniya\MoneyLedger\{LedgerEngine, LedgerEntry, Money};

$ledger = app(LedgerEngine::class);

$ledger->post([
    new LedgerEntry('wallet:buyer_12', LedgerEntry::DEBIT, Money::of(25000, 'INR'), 'ord_991'),
    new LedgerEntry('wallet:seller_8', LedgerEntry::CREDIT, Money::of(23750, 'INR'), 'ord_991'),
    new LedgerEntry('system:platform_fee', LedgerEntry::CREDIT, Money::of(1250, 'INR'), 'ord_991'),
]);
```

## Testing

```bash
composer test
```

## Security & Contributing

If you discover a security vulnerability, please email `nikhilakhiyaniya@gmail.com` instead of using the public issue tracker. Pull requests with unit tests are welcome.

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
