<?php

use App\Livewire\Admin\Env\Index;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('shows how many rows the jobs and failed_jobs tables hold', function () {
    $this->seed(RolePermissionSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    foreach (range(1, 3) as $i) {
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => time(), 'created_at' => time()]);
    }
    DB::table('failed_jobs')->insert(['uuid' => 'a', 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x']);

    Livewire::actingAs($admin)->test(Index::class)
        ->assertViewHas('pendingJobs', 3)
        ->assertViewHas('failedJobs', 1)
        ->assertSee('Pending Jobs')
        ->assertSee('Failed Jobs');

    DB::table('jobs')->update(['created_at' => time() - 3600]);

    Livewire::actingAs($admin)->test(Index::class)->assertSee('Oldest added 1 hour ago');
});
