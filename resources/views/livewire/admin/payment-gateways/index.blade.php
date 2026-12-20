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
            <flux:field wire:key="paypal-{{ $gateways['paypal']['mode'] }}-client_id">
                <flux:label>Client ID</flux:label>
                <flux:input wire:model="gateways.paypal.credentials.{{ $gateways['paypal']['mode'] }}.client_id" />
            </flux:field>
            <flux:field wire:key="paypal-{{ $gateways['paypal']['mode'] }}-client_secret">
                <flux:label>Client Secret</flux:label>
                <flux:input type="password" wire:model="gateways.paypal.credentials.{{ $gateways['paypal']['mode'] }}.client_secret" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('paypal')">Save</flux:button></div>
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
            <flux:field wire:key="stripe-{{ $gateways['stripe']['mode'] }}-publishable_key">
                <flux:label>Publishable Key</flux:label>
                <flux:input wire:model="gateways.stripe.credentials.{{ $gateways['stripe']['mode'] }}.publishable_key" />
            </flux:field>
            <flux:field wire:key="stripe-{{ $gateways['stripe']['mode'] }}-secret_key">
                <flux:label>Secret Key</flux:label>
                <flux:input type="password" wire:model="gateways.stripe.credentials.{{ $gateways['stripe']['mode'] }}.secret_key" />
            </flux:field>
            <flux:field wire:key="stripe-{{ $gateways['stripe']['mode'] }}-webhook_secret">
                <flux:label>Webhook Secret</flux:label>
                <flux:input type="password" wire:model="gateways.stripe.credentials.{{ $gateways['stripe']['mode'] }}.webhook_secret" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('stripe')">Save</flux:button></div>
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
            <flux:field wire:key="bkash-{{ $gateways['bkash']['mode'] }}-username">
                <flux:label>Username</flux:label>
                <flux:input wire:model="gateways.bkash.credentials.{{ $gateways['bkash']['mode'] }}.username" />
            </flux:field>
            <flux:field wire:key="bkash-{{ $gateways['bkash']['mode'] }}-password">
                <flux:label>Password</flux:label>
                <flux:input type="password" wire:model="gateways.bkash.credentials.{{ $gateways['bkash']['mode'] }}.password" />
            </flux:field>
            <flux:field wire:key="bkash-{{ $gateways['bkash']['mode'] }}-app_key">
                <flux:label>App Key</flux:label>
                <flux:input wire:model="gateways.bkash.credentials.{{ $gateways['bkash']['mode'] }}.app_key" />
            </flux:field>
            <flux:field wire:key="bkash-{{ $gateways['bkash']['mode'] }}-app_secret">
                <flux:label>App Secret</flux:label>
                <flux:input type="password" wire:model="gateways.bkash.credentials.{{ $gateways['bkash']['mode'] }}.app_secret" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('bkash')">Save</flux:button></div>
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
            <flux:field wire:key="sslcommerz-{{ $gateways['sslcommerz']['mode'] }}-store_id">
                <flux:label>Store ID</flux:label>
                <flux:input wire:model="gateways.sslcommerz.credentials.{{ $gateways['sslcommerz']['mode'] }}.store_id" />
            </flux:field>
            <flux:field wire:key="sslcommerz-{{ $gateways['sslcommerz']['mode'] }}-store_password">
                <flux:label>Store Password</flux:label>
                <flux:input type="password" wire:model="gateways.sslcommerz.credentials.{{ $gateways['sslcommerz']['mode'] }}.store_password" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('sslcommerz')">Save</flux:button></div>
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
                <flux:input wire:model="gateways.applepay.credentials.merchant_id" placeholder="merchant.com.example" />
            </flux:field>
            <flux:field>
                <flux:label>Merchant Name</flux:label>
                <flux:input wire:model="gateways.applepay.credentials.merchant_name" />
            </flux:field>
            <flux:field>
                <flux:label>Domain</flux:label>
                <flux:input wire:model="gateways.applepay.credentials.domain" placeholder="example.com" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('applepay')">Save</flux:button></div>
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
                <flux:input wire:model="gateways.googlepay.credentials.merchant_id" placeholder="merchant.com.example" />
            </flux:field>
            <flux:field>
                <flux:label>Merchant Name</flux:label>
                <flux:input wire:model="gateways.googlepay.credentials.merchant_name" />
            </flux:field>
            <flux:field>
                <flux:label>Domain</flux:label>
                <flux:input wire:model="gateways.googlepay.credentials.domain" placeholder="example.com" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('googlepay')">Save</flux:button></div>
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
                <flux:input wire:model="gateways.{{ $code }}.name" />
            </flux:field>
            <flux:field>
                <flux:label>Your receiving number</flux:label>
                <flux:input wire:model="gateways.{{ $code }}.credentials.account_number" placeholder="01XXXXXXXXX" />
            </flux:field>
            <flux:field>
                <flux:label>Account type</flux:label>
                <flux:input wire:model="gateways.{{ $code }}.credentials.account_type" placeholder="Personal / Agent / Merchant" />
            </flux:field>
            <flux:field>
                <flux:label>Instructions shown at checkout</flux:label>
                <flux:textarea rows="2" wire:model="gateways.{{ $code }}.credentials.instructions" />
            </flux:field>
            <div class="mt-5 flex justify-end"><flux:button variant="primary" wire:click="save('{{ $code }}')">Save</flux:button></div>
        </x-admin-section-card>
    @endforeach

    </div>
</div>
