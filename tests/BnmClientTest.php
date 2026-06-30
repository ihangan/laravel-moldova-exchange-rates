<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Tests;

use Ihangan\MoldovaExchangeRates\BnmClient;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;

final class BnmClientTest extends TestCase
{
    #[Test]
    public function it_parses_and_normalises_rates_to_one_unit(): void
    {
        $result = (new BnmClient)->parse(self::XML);

        $this->assertSame('2026-06-04', $result['effective_date']);
        $this->assertEqualsWithDelta(20.105, $result['rates']['EUR'], 0.0001);
        // UAH is published per 10 units: 3.9030 / 10 = 0.3903.
        $this->assertEqualsWithDelta(0.3903, $result['rates']['UAH'], 0.0001);
    }

    #[Test]
    public function it_ignores_currencies_outside_the_configured_set(): void
    {
        $result = (new BnmClient)->parse(self::XML);

        // XAU (gold) is in the feed but not configured.
        $this->assertArrayNotHasKey('XAU', $result['rates']);
        $this->assertCount(4, $result['rates']);
    }

    #[Test]
    public function fetch_hits_the_official_xml_endpoint(): void
    {
        Http::fake(['*' => Http::response(self::XML)]);

        $result = (new BnmClient)->fetch();

        $this->assertEqualsWithDelta(17.308, $result['rates']['USD'], 0.0001);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'get_xml=1'));
    }

    #[Test]
    public function it_throws_when_none_of_the_configured_currencies_are_present(): void
    {
        $this->expectException(RuntimeException::class);

        (new BnmClient)->parse('<?xml version="1.0"?><ValCurs Date="04.06.2026"></ValCurs>');
    }

    #[Test]
    public function it_throws_on_invalid_xml(): void
    {
        $this->expectException(RuntimeException::class);

        (new BnmClient)->parse('not xml at all');
    }
}
