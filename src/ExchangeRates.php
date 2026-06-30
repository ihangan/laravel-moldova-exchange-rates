<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates;

use Ihangan\MoldovaExchangeRates\Facades\Bnm;
use Ihangan\MoldovaExchangeRates\Models\ExchangeRate;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;

/**
 * The public API behind the {@see Bnm}
 * facade: refresh the rates, read the latest snapshot, and convert between
 * currencies. Everything pivots through the base currency (MDL), which always
 * has a rate of 1.0.
 */
final class ExchangeRates
{
    public function __construct(private readonly BnmClient $client) {}

    /**
     * Pull the latest rates from BNM and store them, idempotently per currency
     * and date, then drop the cached snapshot.
     *
     * @return int the number of currencies stored
     */
    public function update(): int
    {
        $result = $this->client->fetch();

        foreach ($result['rates'] as $currency => $rate) {
            // whereDate keeps the match working whether the driver stores the
            // date with a time component (SQLite) or without it (Postgres).
            $row = ExchangeRate::query()
                ->where('currency', $currency)
                ->whereDate('effective_date', $result['effective_date'])
                ->first()
                ?? new ExchangeRate([
                    'currency' => $currency,
                    'effective_date' => $result['effective_date'],
                ]);

            $row->rate = (string) $rate;
            $row->fetched_at = now();
            $row->save();
        }

        $this->cache()->forget($this->cacheKey());

        return count($result['rates']);
    }

    /**
     * Latest rates as "base currency per 1 unit", including the base itself.
     *
     * @return array<string, float>
     */
    public function rates(): array
    {
        return $this->snapshot()['rates'];
    }

    public function rate(string $currency): ?float
    {
        return $this->rates()[strtoupper($currency)] ?? null;
    }

    /**
     * Effective date of the rates currently in use (null when none stored yet).
     */
    public function date(): ?string
    {
        return $this->snapshot()['date'];
    }

    /**
     * Convert an amount from one currency into another using the latest rates.
     * Returns null when either side has no rate.
     */
    public function convert(float $amount, string $from, string $to): ?float
    {
        $rates = $this->rates();
        $from = strtoupper($from);
        $to = strtoupper($to);

        if (! isset($rates[$from], $rates[$to])) {
            return null;
        }

        $inBase = $amount * $rates[$from];

        return round($inBase / $rates[$to], 4);
    }

    /**
     * Per-currency movement ('up' / 'down') against the previous publishing day.
     * Unchanged or first-ever rates are omitted.
     *
     * @return array<string, string>
     */
    public function trends(): array
    {
        return $this->snapshot()['trends'];
    }

    /**
     * @return array{date: ?string, rates: array<string, float>, trends: array<string, string>}
     */
    private function snapshot(): array
    {
        /** @var array{date: ?string, rates: array<string, float>, trends: array<string, string>} */
        return $this->cache()->remember($this->cacheKey(), $this->cacheTtl(), function (): array {
            $latest = ExchangeRate::query()->orderByDesc('effective_date')->first();
            if ($latest === null) {
                return ['date' => null, 'rates' => [], 'trends' => []];
            }

            $latestDate = $latest->effective_date->toDateString();

            $rates = [$this->base() => 1.0];
            foreach (ExchangeRate::query()->whereDate('effective_date', $latestDate)->get() as $row) {
                $rates[$row->currency] = (float) $row->rate;
            }

            return [
                'date' => $latestDate,
                'rates' => $rates,
                'trends' => $this->trendsFor($latestDate, $rates),
            ];
        });
    }

    /**
     * @param  array<string, float>  $current
     * @return array<string, string>
     */
    private function trendsFor(string $latestDate, array $current): array
    {
        $previous = ExchangeRate::query()
            ->whereDate('effective_date', '<', $latestDate)
            ->orderByDesc('effective_date')
            ->first();
        if ($previous === null) {
            return [];
        }

        $previousDate = $previous->effective_date->toDateString();

        $previousRates = [];
        foreach (ExchangeRate::query()->whereDate('effective_date', $previousDate)->get() as $row) {
            $previousRates[$row->currency] = (float) $row->rate;
        }

        $trends = [];
        foreach ($current as $code => $rate) {
            if ($code === $this->base() || ! isset($previousRates[$code])) {
                continue;
            }

            $delta = round($rate - $previousRates[$code], 4);
            if ($delta > 0.0) {
                $trends[$code] = 'up';
            } elseif ($delta < 0.0) {
                $trends[$code] = 'down';
            }
        }

        return $trends;
    }

    private function base(): string
    {
        $base = config('moldova-exchange-rates.base', 'MDL');

        return is_string($base) ? strtoupper($base) : 'MDL';
    }

    private function cache(): CacheRepository
    {
        $store = config('moldova-exchange-rates.cache.store');

        return Cache::store(is_string($store) ? $store : null);
    }

    private function cacheKey(): string
    {
        $key = config('moldova-exchange-rates.cache.key', 'bnm-rates:snapshot');

        return is_string($key) ? $key : 'bnm-rates:snapshot';
    }

    private function cacheTtl(): int
    {
        $ttl = config('moldova-exchange-rates.cache.ttl', 21600);

        return is_int($ttl) ? $ttl : 21600;
    }
}
