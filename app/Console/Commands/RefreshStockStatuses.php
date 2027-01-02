<?php

namespace App\Console\Commands;

use App\Support\Stock;
use Illuminate\Console\Command;

class RefreshStockStatuses extends Command
{
    protected $signature = 'stock:refresh';

    protected $description = 'Work out in / low / out of stock again for every product';

    public function handle(): int
    {
        $this->info(Stock::refreshStatuses().' products updated.');

        return self::SUCCESS;
    }
}
