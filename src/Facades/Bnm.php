<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Facades;

use Ihangan\MoldovaExchangeRates\ExchangeRates;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int update()
 * @method static array<string, float> rates()
 * @method static float|null rate(string $currency)
 * @method static string|null date()
 * @method static float|null convert(float $amount, string $from, string $to)
 * @method static array<string, string> trends()
 *
 * @see ExchangeRates
 */
final class Bnm extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ExchangeRates::class;
    }
}
