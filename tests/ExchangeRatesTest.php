<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Tests;

use Ihangan\MoldovaExchangeRates\ExchangeRates;
use Ihangan\MoldovaExchangeRates\Models\ExchangeRate;
use PHPUnit\Framework\Attributes\Test;

final class ExchangeRatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Previous publishing day.
        $this->seedRates('2026-06-03', ['EUR' => 20.0000, 'USD' => 17.5000, 'RON' => 3.8000, 'UAH' => 0.3900]);
        // Latest publishing day.
        $this->seedRates('2026-06-04', ['EUR' => 20.1050, 'USD' => 17.3080, 'RON' => 3.8237, 'UAH' => 0.3903]);
    }

    #[Test]
    public function rates_include_the_base_currency_at_one(): void
    {
        $rates = app(ExchangeRates::class)->rates();

        $this->assertSame(1.0, $rates['MDL']);
        $this->assertEqualsWithDelta(20.105, $rates['EUR'], 0.0001);
    }

    #[Test]
    public function it_reports_the_latest_effective_date(): void
    {
        $this->assertSame('2026-06-04', app(ExchangeRates::class)->date());
    }

    #[Test]
    public function it_converts_through_the_base_currency(): void
    {
        $service = app(ExchangeRates::class);

        // 250 EUR -> 5026.25 MDL.
        $this->assertEqualsWithDelta(5026.25, $service->convert(250, 'EUR', 'MDL'), 0.01);
        // 250 EUR -> 5026.25 MDL -> 290.4 USD.
        $this->assertEqualsWithDelta(290.4, $service->convert(250, 'EUR', 'USD'), 0.1);
    }

    #[Test]
    public function it_returns_null_when_a_currency_has_no_rate(): void
    {
        $this->assertNull(app(ExchangeRates::class)->convert(100, 'GBP', 'MDL'));
    }

    #[Test]
    public function it_reports_per_currency_trends_against_the_previous_day(): void
    {
        $trends = app(ExchangeRates::class)->trends();

        $this->assertSame('up', $trends['EUR']);   // 20.0000 -> 20.1050
        $this->assertSame('down', $trends['USD']); // 17.5000 -> 17.3080
    }

    /**
     * @param  array<string, float>  $rates
     */
    private function seedRates(string $date, array $rates): void
    {
        foreach ($rates as $currency => $rate) {
            ExchangeRate::query()->create([
                'currency' => $currency,
                'rate' => $rate,
                'effective_date' => $date,
                'fetched_at' => now(),
            ]);
        }
    }
}
