<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One currency's official BNM rate for a given publishing date.
 *
 * @property int $id
 * @property string $currency
 * @property numeric-string $rate
 * @property Carbon $effective_date
 * @property Carbon $fetched_at
 */
class ExchangeRate extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'currency',
        'rate',
        'effective_date',
        'fetched_at',
    ];

    public function getTable(): string
    {
        $table = config('moldova-exchange-rates.table', 'bnm_exchange_rates');

        return is_string($table) ? $table : 'bnm_exchange_rates';
    }

    public function getConnectionName(): ?string
    {
        $connection = config('moldova-exchange-rates.connection');

        return is_string($connection) ? $connection : parent::getConnectionName();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rate' => 'decimal:4',
            'effective_date' => 'date',
            'fetched_at' => 'datetime',
        ];
    }
}
