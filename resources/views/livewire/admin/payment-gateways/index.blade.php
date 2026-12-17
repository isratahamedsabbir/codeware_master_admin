<div class="max-w-[1600px] space-y-6">
    <div class="columns-1 lg:columns-2 gap-5 [&>*]:mb-5 [&>*]:break-inside-avoid">

    @if (isset($gateways['paypal']))
        {{-- PayPal --}}
        <x-admin-section-card icon="credit-card" title="PayPal">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.paypal.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Mode</flux:label>
                <select wire:model.live="gateways.paypal.mode"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700">
                    <option value="sandbox">Sandbox</option>
                    <option value="live">Live</option>
                </select>
            </flux:field>
            <flux:field>
                <flux:label>Client ID</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.paypal.credentials.client_id" />
            </flux:field>
            <flux:field>
                <flux:label>Client Secret</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.paypal.credentials.client_secret" />
            </flux:field>
        </x-admin-section-card>
    @endif

    @if (isset($gateways['stripe']))
        {{-- Stripe --}}
        <x-admin-section-card icon="credit-card" title="Stripe" icon-color="bg-indigo-500/10 text-indigo-600">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.stripe.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Mode</flux:label>
                <select wire:model.live="gateways.stripe.mode"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700">
                    <option value="test">Test</option>
                    <option value="live">Live</option>
                </select>
            </flux:field>
            <flux:field>
                <flux:label>Publishable Key</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.stripe.credentials.publishable_key" />
            </flux:field>
            <flux:field>
                <flux:label>Secret Key</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.stripe.credentials.secret_key" />
            </flux:field>
            <flux:field>
                <flux:label>Webhook Secret</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.stripe.credentials.webhook_secret" />
            </flux:field>
        </x-admin-section-card>
    @endif

    @if (isset($gateways['bkash']))
        {{-- bKash --}}
        <x-admin-section-card icon="credit-card" title="bKash" icon-color="bg-rose-500/10 text-rose-600">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.bkash.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Mode</flux:label>
                <select wire:model.live="gateways.bkash.mode"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700">
                    <option value="sandbox">Sandbox</option>
                    <option value="live">Live</option>
                </select>
            </flux:field>
            <flux:field>
                <flux:label>Username</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.bkash.credentials.username" />
            </flux:field>
            <flux:field>
                <flux:label>Password</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.bkash.credentials.password" />
            </flux:field>
            <flux:field>
                <flux:label>App Key</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.bkash.credentials.app_key" />
            </flux:field>
            <flux:field>
                <flux:label>App Secret</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.bkash.credentials.app_secret" />
            </flux:field>
        </x-admin-section-card>
    @endif

    @if (isset($gateways['sslcommerz']))
        {{-- SSLCommerz --}}
        <x-admin-section-card icon="credit-card" title="SSLCommerz" icon-color="bg-amber-500/10 text-amber-600">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.sslcommerz.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Mode</flux:label>
                <select wire:model.live="gateways.sslcommerz.mode"
                    class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm text-zinc-700">
                    <option value="sandbox">Sandbox</option>
                    <option value="live">Live</option>
                </select>
            </flux:field>
            <flux:field>
                <flux:label>Store ID</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.sslcommerz.credentials.store_id" />
            </flux:field>
            <flux:field>
                <flux:label>Store Password</flux:label>
                <flux:input type="password" wire:model.live.debounce.800ms="gateways.sslcommerz.credentials.store_password" />
            </flux:field>
        </x-admin-section-card>
    @endif

    @if (isset($gateways['applepay']))
        {{-- Apple Pay --}}
        <x-admin-section-card icon="credit-card" title="Apple Pay" icon-color="bg-zinc-500/10 text-zinc-600">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.applepay.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Merchant ID</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.applepay.credentials.merchant_id" placeholder="merchant.com.example" />
            </flux:field>
            <flux:field>
                <flux:label>Merchant Name</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.applepay.credentials.merchant_name" />
            </flux:field>
            <flux:field>
                <flux:label>Domain</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.applepay.credentials.domain" placeholder="example.com" />
            </flux:field>
        </x-admin-section-card>
    @endif

    @if (isset($gateways['googlepay']))
        {{-- Google Pay --}}
        <x-admin-section-card icon="credit-card" title="Google Pay" icon-color="bg-blue-500/10 text-blue-600">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.googlepay.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <flux:field>
                <flux:label>Merchant ID</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.googlepay.credentials.merchant_id" placeholder="merchant.com.example" />
            </flux:field>
            <flux:field>
                <flux:label>Merchant Name</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.googlepay.credentials.merchant_name" />
            </flux:field>
            <flux:field>
                <flux:label>Domain</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.googlepay.credentials.domain" placeholder="example.com" />
            </flux:field>
        </x-admin-section-card>
    @endif

    {{-- Manual payment: the customer sends money to this number and enters the TrxID at checkout. --}}
    @foreach ($gateways as $code => $gateway)
        @continue(! \App\Support\PaymentMethods::isManual($code))
        <x-admin-section-card icon="device-phone-mobile" :title="$gateway['name']" icon-color="bg-amber-500/10 text-amber-600" wire:key="manual-{{ $code }}">
            <x-slot:actions>
                <flux:switch wire:model.live="gateways.{{ $code }}.is_enabled" aria-label="Enable" />
            </x-slot:actions>

            <p class="text-xs text-zinc-500">Manual payment — customers send money to your number and enter their TrxID at checkout. You approve or reject it on the order.</p>
            <flux:field>
                <flux:label>Display name</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.{{ $code }}.name" />
            </flux:field>
            <flux:field>
                <flux:label>Your receiving number</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.{{ $code }}.credentials.account_number" placeholder="01XXXXXXXXX" />
            </flux:field>
            <flux:field>
                <flux:label>Account type</flux:label>
                <flux:input wire:model.live.debounce.800ms="gateways.{{ $code }}.credentials.account_type" placeholder="Personal / Agent / Merchant" />
            </flux:field>
            <flux:field>
                <flux:label>Instructions shown at checkout</flux:label>
                <flux:textarea rows="2" wire:model.live.debounce.800ms="gateways.{{ $code }}.credentials.instructions" />
            </flux:field>
        </x-admin-section-card>
    @endforeach

    </div>
</div>
