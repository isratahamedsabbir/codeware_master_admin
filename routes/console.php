<?php

use App\Models\CrmSync;
use App\Models\DataTransfer;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('contacts:flush-alerts')->everyMinute();

Schedule::command('sanctum:prune-expired --hours=24')->daily();

// CRM: failed sends, and old log rows.
Schedule::command('crm:retry')->everyMinute()->withoutOverlapping(10);
Schedule::command('model:prune', ['--model' => [CrmSync::class]])->daily();

// Old import/export records and their files.
Schedule::command('model:prune', ['--model' => [DataTransfer::class]])->daily();

// A live site's config and route caches, rebuilt after anything that clears them.
Schedule::command('cache:warm')->everyMinute()->environments(['production'])->withoutOverlapping();
