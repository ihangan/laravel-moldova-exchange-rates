<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SimpleXMLElement;
use Throwable;

/**
 * Reads the official exchange rates published by the National Bank of Moldova
 * from its public XML feed. Rates are normalised to MDL per 1 unit.
 */
final class BnmClient
{
    /**
     * The feed needs an explicit date. We ask for today and, on a day BNM does
     * not publish (weekend / holiday) or near a timezone midnight, walk back a
     * few days until a valid response comes back.
     *
     * @return array{effective_date: string, rates: array<string, float>}
     */
    public function fetch(): array
    {
        $endpoint = $this->config('endpoint', 'https://www.bnm.md/en/official_exchange_rates');
        $timeout = $this->intConfig('http.timeout', 15);
        $retries = $this->intConfig('http.retries', 2);
        $lookback = $this->intConfig('http.lookback_days', 4);

        $lastError = 'unknown error';
        for ($daysBack = 0; $daysBack <= $lookback; $daysBack++) {
            $date = now()->subDays($daysBack)->format('d.m.Y');

            $response = Http::timeout($timeout)
                ->retry($retries, 1000)
                ->get($endpoint, ['get_xml' => 1, 'date' => $date]);

            if ($response->failed()) {
                $lastError = "status {$response->status()} for date {$date}";

                continue;
            }

            try {
                return $this->parse($response->body());
            } catch (RuntimeException $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new RuntimeException("BNM request failed: {$lastError}.");
    }

    /**
     * @return array{effective_date: string, rates: array<string, float>}
     */
    public function parse(string $body): array
    {
        try {
            $xml = new SimpleXMLElement($body);
        } catch (Throwable $e) {
            throw new RuntimeException('BNM response is not valid XML.', 0, $e);
        }

        $date = (string) ($xml['Date'] ?? '');
        $effectiveDate = CarbonImmutable::createFromFormat('d.m.Y', $date);
        if (! $effectiveDate instanceof CarbonImmutable) {
            throw new RuntimeException("BNM response carries an unparseable date: '{$date}'.");
        }

        $targets = $this->currencies();

        $rates = [];
        foreach ($xml->Valute as $valute) {
            $code = strtoupper(trim((string) $valute->CharCode));
            if (! in_array($code, $targets, true)) {
                continue;
            }

            $nominal = (int) $valute->Nominal;
            $value = (float) str_replace(',', '.', (string) $valute->Value);
            if ($nominal <= 0 || $value <= 0.0) {
                continue;
            }

            $rates[$code] = round($value / $nominal, 4);
        }

        if ($rates === []) {
            throw new RuntimeException('BNM response contained none of the configured currencies.');
        }

        return [
            'effective_date' => $effectiveDate->toDateString(),
            'rates' => $rates,
        ];
    }

    /**
     * @return list<string>
     */
    private function currencies(): array
    {
        $configured = config('moldova-exchange-rates.currencies', []);

        $out = [];
        foreach (is_array($configured) ? $configured : [] as $code) {
            if (is_string($code)) {
                $out[] = strtoupper($code);
            }
        }

        return $out;
    }

    private function config(string $key, string $default): string
    {
        $value = config('moldova-exchange-rates.'.$key, $default);

        return is_string($value) ? $value : $default;
    }

    private function intConfig(string $key, int $default): int
    {
        $value = config('moldova-exchange-rates.'.$key, $default);

        return is_int($value) ? $value : $default;
    }
}
