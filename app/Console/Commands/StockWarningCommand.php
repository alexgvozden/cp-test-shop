<?php

namespace App\Console\Commands;

use App\Jobs\SendStockWarning;
use Illuminate\Console\Command;

class StockWarningCommand extends Command
{
    protected $signature = 'shop:stock-warning';

    protected $description = 'Queue the nightly low stock warning mail for the shop';

    public function handle(): int
    {
        SendStockWarning::dispatch();

        $this->info('Stock warning queued.');

        return self::SUCCESS;
    }
}
