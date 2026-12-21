<?php

namespace App\Support;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a text message to a Telegram chat through the Bot API (sendMessage).
 *
 * The bot token and chat id are TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID in .env
 * (config/services.php), edited at Admin → Settings → Telegram. They are
 * secrets, so they are kept out of the settings table, which the public API
 * and the settings export read from.
 *
 * Sending never throws: a notification channel being down must not fail the
 * request that triggered it (a visitor's contact form is already saved by the
 * time this runs). The result is a bool, and failures are logged without the
 * exception message — Laravel's HTTP errors carry the full request URL, and the
 * bot token is part of that URL.
 */
final class Telegram
{
    /** Telegram rejects a message longer than this. */
    private const MAX_LENGTH = 4096;

    /** Whether both the token and the chat id have been filled in. */
    public static function configured(): bool
    {
        return filled(config('services.telegram.bot_token')) && filled(config('services.telegram.chat_id'));
    }

    /**
     * Announces a new contact-form submission, if the Contacts → Notifications
     * "Send to Telegram" switch is on. The one place both ways a contact arrives
     * (the public API and the themes' Livewire contact form) go through, so the
     * switch means the same thing for both.
     *
     * @param  array<string, mixed>  $details  Label => value; empty values are left out.
     */
    public static function notifyContact(string $subject, array $details): void
    {
        if (! Setting::contactTelegramEnabled()) {
            return;
        }

        $lines = collect($details)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value, $label) => "{$label}: {$value}")
            ->implode("\n");

        self::send("New contact: {$subject}\n\n{$lines}");
    }

    /**
     * Announces a newly placed order, if the Orders → Notifications "Send to
     * Telegram" switch is on (and a bot token + chat id are set). Never throws —
     * see send(): a wrong token or a Telegram outage is logged and the order is
     * unaffected. Runs from the queued SendOrderNotifications job anyway.
     */
    public static function notifyOrder(Order $order): void
    {
        if (! Setting::orderTelegramEnabled()) {
            return;
        }

        try {
            $order->loadMissing('items', 'transactions');

            $items = $order->items
                ->map(fn ($item) => "• {$item->item_name} × {$item->quantity}")
                ->implode("\n");

            $trx = $order->transactions->first()?->meta['trx_id'] ?? null;

            $lines = array_filter([
                "New order {$order->order_number}",
                'Source: Order',
                '',
                "Customer: {$order->customer_name}",
                "Phone: {$order->customer_phone}",
                $order->shipping_address ? "Address: {$order->shipping_address}" : null,
                '',
                $items,
                '',
                "Total: {$order->total} {$order->currency}",
                'Payment: '.PaymentMethods::label((string) $order->payment_method).($trx ? " (TrxID {$trx})" : '').' — '.$order->payment_status,
                route('admin.orders.show', $order->id),
            ], fn ($line) => $line !== null);

            self::send(implode("\n", $lines));
        } catch (Throwable $e) {
            // Building the message must not be able to hurt the order either.
            Log::warning('Order Telegram notification skipped ('.class_basename($e).').', ['order_id' => $order->id]);
        }
    }

    /**
     * @param  ?string  $token  Override the saved token (the Settings screen's "Send test" uses what is typed, before saving).
     * @param  ?string  $chatId  Override the saved chat id.
     */
    public static function send(string $text, ?string $token = null, ?string $chatId = null): bool
    {
        $token = trim((string) ($token ?? config('services.telegram.bot_token')));
        $chatId = trim((string) ($chatId ?? config('services.telegram.chat_id')));

        if ($token === '' || $chatId === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(10)
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => Str::limit($text, self::MAX_LENGTH - 3, '...'),
                ]);

            if (! $response->successful()) {
                // Status + Telegram's own description only — never the URL (it holds the token).
                Log::warning('Telegram rejected the message.', [
                    'status' => $response->status(),
                    'description' => $response->json('description'),
                ]);
            }

            return $response->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram message could not be sent ('.class_basename($e).').');

            return false;
        }
    }
}
