{{-- Shown on the account pages until the address is proven. Orders placed as a
     guest with this email stay hidden until then — see Order::scopeForCustomer(). --}}
@if (auth()->check() && ! auth()->user()->hasVerifiedEmail())
    <div class="mb-4 rounded-md border border-zinc-200 bg-white p-4 text-sm" data-test="verify-email-notice">
        <p class="font-semibold text-amber-600">{{ __('Your email address is unverified.') }}</p>
        <p class="mt-1 text-gray-500">{{ __('Verify it to see orders you placed with this email without signing in.') }}</p>

        @if (session('status') === 'verification-link-sent')
            <p class="mt-2 text-sm text-green-600">{{ __('A new verification link has been sent to your email address.') }}</p>
        @else
            <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                @csrf
                <button type="submit" class="font-semibold underline underline-offset-2 hover:opacity-80">
                    {{ __('Click here to re-send the verification email.') }}
                </button>
            </form>
        @endif
    </div>
@elseif (auth()->check() && request()->boolean('verified'))
    <div class="mb-4 rounded-md border border-zinc-200 bg-white p-4 text-sm font-semibold text-green-600">
        {{ __('Your email address is verified.') }}
    </div>
@endif
