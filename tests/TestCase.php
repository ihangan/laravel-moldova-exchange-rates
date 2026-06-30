<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Tests;

use Ihangan\MoldovaExchangeRates\MoldovaExchangeRatesServiceProvider;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected const XML = <<<'XML'
    <?xml version="1.0" encoding="UTF-8"?>
    <ValCurs Date="04.06.2026" name="Official exchange rate">
        <Valute ID="47"><CharCode>EUR</CharCode><Nominal>1</Nominal><Name>Euro</Name><Value>20.1050</Value></Valute>
        <Valute ID="44"><CharCode>USD</CharCode><Nominal>1</Nominal><Name>US Dollar</Name><Value>17.3080</Value></Valute>
        <Valute ID="36"><CharCode>UAH</CharCode><Nominal>10</Nominal><Name>Hryvnia</Name><Value>3.9030</Value></Valute>
        <Valute ID="38"><CharCode>RON</CharCode><Nominal>1</Nominal><Name>Romanian Leu</Name><Value>3.8237</Value></Valute>
        <Valute ID="99"><CharCode>XAU</CharCode><Nominal>1</Nominal><Name>Gold</Name><Value>9999.0000</Value></Valute>
    </ValCurs>
    XML;

    /**
     * @param  Application  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [MoldovaExchangeRatesServiceProvider::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $migration = include __DIR__.'/../database/migrations/create_bnm_exchange_rates_table.php.stub';
        $migration->up();
    }
}
