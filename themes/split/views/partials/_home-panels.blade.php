{{-- The panel login buttons. Each panel has its own login on its own host;
     route('login') is the customer login, which this theme does not have. --}}
<div class="mt-8 flex flex-col gap-3">
    <a href="{{ route('admin.login') }}" class="split-button">{{ __('Admin Login') }}</a>
    @if ($showDealerLogin ?? false)
        <a href="{{ route('dealer.login') }}" class="split-button split-button-outline">{{ __('Dealer Login') }}</a>
    @endif
    @if ($showDeliveryLogin ?? false)
        <a href="{{ route('delivery.login') }}" class="split-button split-button-outline">{{ __('Delivery Login') }}</a>
    @endif
</div>
