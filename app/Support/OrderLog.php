<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * One dedicated log (storage/logs/orders-YYYY-MM-DD.log, 30 days) for everything
 * that happens to an order or its payment, so "where did this order / payment
 * go?" has an answer. Every line carries the same few keys — event, order_number,
 * customer email, payment method, request path, ip — so a single grep finds it:
 *
 *     grep jane@example.com storage/logs/orders-*.log
 *     grep order.failed     storage/logs/orders-*.log
 *
 * Events: order.placed, order.rejected (validation / business rule said no),
 * order.failed (unexpected error), checkout.invalid (form errors), payment.* .
 * Logging can never break the order: every call swallows its own failure.
 * Card/wallet secrets are never passed in — only the manual-payment TrxID, which
 * is the customer's receipt, not a credential.
 */
final class OrderLog
{
    public static function placed(Order $order, array $context = []): void
    {
        self::write('info', 'order.placed', [
            'order_number' => $order->order_number,
            'order_id' => $order->id,
            'user_id' => $order->user_id,
            'email' => $order->customer_email,
            'payment_method' => $order->payment_method,
            'total' => (string) $order->total,
            'currency' => $order->currency,
        ] + $context);
    }

    /** The order was refused for a reason the shopper can fix (stock, coupon, COD on a download…). */
    public static function rejected(string $reason, array $context = []): void
    {
        self::write('warning', 'order.rejected', ['reason' => $reason] + $context);
    }

    /** Something unexpected broke while placing an order — the one to look for when an order is "missing". */
    public static function failed(Throwable $e, array $context = []): void
    {
        self::write('error', 'order.failed', [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'at' => basename($e->getFile()).':'.$e->getLine(),
        ] + $context);
    }

    /** Checkout form refused (only the field names — values may be personal). */
    public static function invalid(array $fields, array $context = []): void
    {
        self::write('warning', 'checkout.invalid', ['fields' => $fields] + $context);
    }

    /**
     * Anything about a payment: manual TrxID submitted / duplicate, admin
     * approved / rejected, payment_status changed.
     */
    public static function payment(string $event, ?Order $order, array $context = []): void
    {
        self::write(
            in_array($event, ['rejected', 'duplicate_trx'], true) ? 'warning' : 'info',
            'payment.'.$event,
            array_filter([
                'order_number' => $order?->order_number,
                'order_id' => $order?->id,
                'email' => $order?->customer_email,
                'payment_method' => $order?->payment_method,
            ], fn ($v) => $v !== null) + $context,
        );
    }

    private static function write(string $level, string $event, array $context): void
    {
        try {
            $request = app()->runningInConsole() ? null : request();

            Log::channel('orders')->{$level}($event, array_filter($context + [
                'path' => $request?->path(),
                'ip' => $request?->ip(),
                'auth_user' => auth()->id(),
            ], fn ($v) => $v !== null && $v !== ''));
        } catch (Throwable) {
            // A logging problem must never become an order problem.
        }
    }
}
