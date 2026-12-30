<?php

use App\Jobs\SendOrderNotifications;
use App\Mail\TemplateDrivenMail;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\OrderSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

it('queues no order email for seeded orders, but still does for a real one', function () {
    $this->seed(RolePermissionSeeder::class);
    User::factory()->create()->assignRole('admin');
    Queue::fake();
    Mail::fake();

    $this->seed(OrderSeeder::class);

    expect(Order::count())->toBe(100);
    Queue::assertNotPushed(SendOrderNotifications::class);
    Mail::assertNothingQueued();
    Mail::assertNotSent(TemplateDrivenMail::class);

    Order::factory()->create();

    Queue::assertPushed(SendOrderNotifications::class, 1);
});
