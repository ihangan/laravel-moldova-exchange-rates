<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Tests;

use Ihangan\MoldovaExchangeRates\ExchangeRates;
use Ihangan\MoldovaExchangeRates\Jobs\UpdateRatesJob;
use Ihangan\MoldovaExchangeRates\Models\ExchangeRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;

final class UpdateRatesTest extends TestCase
{
    #[Test]
    public function it_stores_the_configured_rates(): void
    {
        Http::fake(['*' => Http::response(self::XML)]);

        $count = app(ExchangeRates::class)->update();

        $this->assertSame(4, $count);
        $this->assertSame(4, ExchangeRate::query()->count());

        $eur = ExchangeRate::query()->where('currency', 'EUR')->firstOrFail();
        $this->assertSame('20.1050', $eur->rate);
        $this->assertSame('2026-06-04', $eur->effective_date->toDateString());

        $uah = ExchangeRate::query()->where('currency', 'UAH')->firstOrFail();
        $this->assertSame('0.3903', $uah->rate);
    }

    #[Test]
    public function it_is_idempotent_for_the_same_day(): void
    {
        Http::fake(['*' => Http::response(self::XML)]);

        app(ExchangeRates::class)->update();
        app(ExchangeRates::class)->update();

        $this->assertSame(4, ExchangeRate::query()->count());
    }

    #[Test]
    public function the_command_fetches_and_stores(): void
    {
        Http::fake(['*' => Http::response(self::XML)]);

        $this->artisan('bnm:update-rates')->assertSuccessful();

        $this->assertSame(4, ExchangeRate::query()->count());
    }

    #[Test]
    public function the_queue_option_dispatches_the_job(): void
    {
        Queue::fake();

        $this->artisan('bnm:update-rates', ['--queue' => true])->assertSuccessful();

        Queue::assertPushed(UpdateRatesJob::class);
        $this->assertSame(0, ExchangeRate::query()->count());
    }
}
