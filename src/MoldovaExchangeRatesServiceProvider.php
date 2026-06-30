<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates;

use Ihangan\MoldovaExchangeRates\Commands\UpdateRatesCommand;
use Illuminate\Console\Scheduling\Schedule;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class MoldovaExchangeRatesServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-moldova-exchange-rates')
            ->hasConfigFile('moldova-exchange-rates')
            ->hasMigration('create_bnm_exchange_rates_table')
            ->hasCommand(UpdateRatesCommand::class)
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations()
                    ->askToStarRepoOnGitHub('ihangan/laravel-moldova-exchange-rates');
            });
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ExchangeRates::class);
    }

    public function packageBooted(): void
    {
        // Opt-in auto-scheduling. Leave config 'schedule' false to wire the
        // command into your own scheduler instead.
        $this->app->booted(function (): void {
            $schedule = config('moldova-exchange-rates.schedule');
            if (! is_string($schedule) || $schedule === '') {
                return;
            }

            $event = $this->app->make(Schedule::class)
                ->command(UpdateRatesCommand::class)
                ->withoutOverlapping();

            match ($schedule) {
                'hourly' => $event->hourly(),
                'daily' => $event->dailyAt('09:00'),
                default => $event->twiceDaily(9, 15),
            };
        });
    }
}
