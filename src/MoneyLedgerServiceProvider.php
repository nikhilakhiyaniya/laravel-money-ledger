<?php

declare(strict_types=1);

namespace NikhilAkhiyaniya\MoneyLedger;

use Illuminate\Support\ServiceProvider;

class MoneyLedgerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/money-ledger.php', 'money-ledger');

        $this->app->singleton(LedgerEngine::class, function ($app) {
            return new LedgerEngine(
                allowOverdraft: (bool) $app['config']->get('money-ledger.allow_overdraft', false)
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/money-ledger.php' => $this->app->configPath('money-ledger.php'),
            ], 'money-ledger-config');
        }
    }
}
