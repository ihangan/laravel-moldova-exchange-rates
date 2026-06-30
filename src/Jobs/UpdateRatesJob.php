<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Jobs;

use Ihangan\MoldovaExchangeRates\ExchangeRates;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Queued path for refreshing the rates. The host application runs it on its own
 * worker; the package only provides the job.
 */
final class UpdateRatesJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function handle(ExchangeRates $rates): void
    {
        $rates->update();
    }
}
