<?php

namespace App\Console\Commands;

use App\Support\Domains;
use Illuminate\Console\Command;

/** The way back in when a wrong domain saved in the panel locks everyone out. */
class ResetDomains extends Command
{
    protected $signature = 'domains:reset';

    protected $description = 'Clear the saved panel domains and fall back to the defaults';

    public function handle(): int
    {
        Domains::save(array_fill_keys(array_keys(Domains::LABELS), null));

        $this->info('Domains cleared. The defaults from the app config are in use again.');

        return self::SUCCESS;
    }
}
