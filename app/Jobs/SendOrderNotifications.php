<?php

namespace App\Jobs;

use App\Mail\QueuedMail;
use App\Models\Order;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Services\OrderEmailService;
use App\Support\Telegram;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Everything that is sent *about* a placed order — the customer's confirmation
 * and the admin's alert — runs here, on the queue, so a slow mail server (or an
 * SMS / Telegram gateway) never makes the shopper wait on "Place order".
 *
 * New order-time messages (an SMS, a Telegram ping…) belong in handle(), not in
 * OrderPlacement or the checkout component. Needs `php artisan queue:work --queue=high,default`
 * (`composer dev` already runs one).
 */
class SendOrderNotifications implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public int $orderId)
    {
        $this->onQueue(QueuedMail::QUEUE);
    }

    public function handle(OrderEmailService $emails): void
    {
        $order = Order::find($this->orderId);

        if ($order === null) {
            return;
        }

        // Every channel is best-effort and independent: one failing (bad SMTP, a
        // wrong Telegram token…) is logged and the rest still go out. Nothing
        // here can affect the order, which is long committed.
        $channels = [
            'customer email' => fn () => $emails->sendCustomerConfirmation($order),
            'admin email' => fn () => $emails->sendAdminNotification($order),
            'telegram' => fn () => Telegram::notifyOrder($order),
            'admin bell' => fn () => Notification::send(
                User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))->get(),
                new AdminAlert(
                    'New order '.$order->order_number,
                    "{$order->customer_name} — {$order->currency} ".number_format((float) $order->total, 2),
                    route('admin.orders.show', $order->id),
                    'Order',
                ),
            ),
        ];

        foreach ($channels as $name => $send) {
            try {
                $send();
            } catch (Throwable $e) {
                Log::error("Order {$name} notification failed", [
                    'order_id' => $order->id,
                    'error' => class_basename($e),
                ]);
            }
        }
    }
}
