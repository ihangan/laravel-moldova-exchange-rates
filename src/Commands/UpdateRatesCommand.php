<?php

declare(strict_types=1);

namespace Ihangan\MoldovaExchangeRates\Commands;

use Ihangan\MoldovaExchangeRates\ExchangeRates;
use Ihangan\MoldovaExchangeRates\Jobs\UpdateRatesJob;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use RuntimeException;

final class UpdateRatesCommand extends Command
{
    protected $signature = 'bnm:update-rates {--queue : Dispatch the update onto the queue instead of running it now}';

    protected $description = 'Fetch the latest official BNM exchange rates and store them.';

    public function handle(ExchangeRates $rates): int
    {
        if ($this->option('queue')) {
            Bus::dispatch(new UpdateRatesJob);
            $this->info('Exchange-rate update queued.');

            return self::SUCCESS;
        }

        try {
            $count = $rates->update();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf('Stored %d exchange rates (effective %s).', $count, $rates->date() ?? 'n/a'));

        return self::SUCCESS;
    }
}
