<?php

namespace App\Support;

use App\Models\PaymentGateway;

/**
 * Cash on Delivery is the only payment method actually processed end-to-end —
 * its "processing" is simply staying pending until an admin marks it paid on
 * delivery, which is how COD works in reality anyway. The gateways below
 * (PayPal, Stripe, bKash, SSLCommerz, Apple Pay) are structural placeholders:
 * selectable at checkout once enabled in Settings → Payment Gateways, and
 * recorded on the order/transaction, but no real SDK/webhook integration
 * exists yet — an order paid through one of them just stays
 * payment_status=pending until that gateway is actually wired up.
 */
class PaymentMethods
{
    public const COD = 'cod';

    /**
     * Manual payment: the customer sends money to the shop's own bKash / Nagad /
     * Rocket (…) number and types the sender number and the TrxID at checkout.
     * An admin checks the TrxID against the wallet and approves or rejects it
     * on the order. Gateway codes of this kind are prefixed `manual_`.
     */
    public const MANUAL_PREFIX = 'manual_';

    public static function isManual(?string $method): bool
    {
        return $method !== null && str_starts_with($method, self::MANUAL_PREFIX);
    }

    /** The shop's receiving account for a manual method: number, type, instructions. */
    public static function manualAccount(string $method): array
    {
        $gateway = PaymentGateway::where('code', $method)->first();

        return [
            'number' => (string) $gateway?->credential('account_number', ''),
            'type' => (string) $gateway?->credential('account_type', ''),
            'instructions' => (string) $gateway?->credential('instructions', ''),
        ];
    }

    /**
     * @return array<string, string> method key => label
     */
    public static function available(): array
    {
        $methods = [self::COD => 'Cash on Delivery'];

        foreach (PaymentGateway::enabled()->orderBy('sort_order')->get() as $gateway) {
            $methods[$gateway->code] = $gateway->name;
        }

        return $methods;
    }

    /**
     * The methods a cart can actually be paid with. A digital product is
     * delivered as a download, so there is nothing to collect cash on — a cart
     * holding one offers online gateways only.
     *
     * @return array<string, string>
     */
    public static function availableFor(bool $hasDigital): array
    {
        $methods = self::available();

        if ($hasDigital) {
            unset($methods[self::COD]);
        }

        return $methods;
    }

    public static function isAvailable(string $method): bool
    {
        return array_key_exists($method, self::available());
    }

    public static function label(string $method): string
    {
        return self::available()[$method] ?? ucfirst($method);
    }

    /**
     * The storefront icon (an <x-storefront.icon> name) for a payment method:
     * cash for COD, a phone for mobile wallets, a card for everything else.
     */
    public static function icon(string $method): string
    {
        return match (str_replace(self::MANUAL_PREFIX, '', strtolower($method))) {
            self::COD => 'banknotes',
            'bkash', 'nagad', 'rocket', 'applepay' => 'smartphone',
            'bank' => 'banknotes',
            'paypal' => 'wallet',
            default => 'credit-card',
        };
    }
}
