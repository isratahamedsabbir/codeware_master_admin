@php
    $input = 'mt-1 block w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/20';
    $label = 'block text-sm font-semibold text-sf-text';
@endphp
<form wire:submit="save" class="space-y-5">
    <div>
        <label class="{{ $label }}" for="l-name">{{ __('Product name') }}</label>
        <input id="l-name" type="text" wire:model="name" class="{{ $input }}" maxlength="255">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="{{ $label }}" for="l-details">{{ __('Details') }}</label>
        <textarea id="l-details" rows="5" wire:model="details" class="{{ $input }}"></textarea>
        @error('details') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="{{ $label }}" for="l-cond">{{ __('Condition') }}</label>
            <select id="l-cond" wire:model="product_condition" class="{{ $input }}">
                <option value="new">{{ __('New') }}</option>
                <option value="used">{{ __('Used') }}</option>
            </select>
            @error('product_condition') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $label }}" for="l-price">{{ __('Price (optional)') }}</label>
            <input id="l-price" type="number" step="0.01" min="0" wire:model="price" class="{{ $input }}">
            @error('price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $label }}" for="l-district">{{ __('District') }}</label>
            <select id="l-district" wire:model="district_id" class="{{ $input }}">
                <option value="">{{ __('Select district') }}</option>
                @foreach ($districts as $district)
                    <option value="{{ $district->id }}">{{ $district->name }}</option>
                @endforeach
            </select>
            @error('district_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="{{ $label }}" for="l-address">{{ __('Address') }}</label>
            <input id="l-address" type="text" wire:model="address" class="{{ $input }}" maxlength="255">
            @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="{{ $label }}" for="l-thumb">{{ __('Thumbnail') }}</label>
        <div class="mt-2 flex items-center gap-4">
            @if ($thumb)
                <img src="{{ $thumb->temporaryUrl() }}" alt="" class="size-20 rounded-lg object-cover">
            @elseif ($currentThumb)
                <img src="{{ $currentThumb }}" alt="" class="size-20 rounded-lg object-cover">
            @endif
            <input id="l-thumb" type="file" wire:model="thumb" accept="image/jpeg,image/png,image/webp,image/avif" class="text-sm">
        </div>
        <div wire:loading wire:target="thumb" class="mt-1 text-xs text-zinc-500">{{ __('Uploading…') }}</div>
        @error('thumb') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label class="{{ $label }}" for="l-images">{{ __('More images') }}</label>
        <input id="l-images" type="file" multiple wire:model="newImages" accept="image/jpeg,image/png,image/webp,image/avif" class="mt-2 text-sm">
        <p class="mt-1 text-xs text-zinc-500">{{ __('Up to 10 images, 3 MB each.') }}</p>
        <div wire:loading wire:target="newImages" class="mt-1 text-xs text-zinc-500">{{ __('Uploading…') }}</div>
        @error('newImages') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        @error('newImages.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

        <div class="mt-3 flex flex-wrap gap-3">
            @foreach ($gallery as $id => $url)
                <div class="relative" wire:key="g-{{ $id }}">
                    <img src="{{ $url }}" alt="" class="size-20 rounded-lg object-cover">
                    <button type="button" wire:click="removeGalleryImage({{ $id }})" aria-label="{{ __('Remove') }}"
                        class="absolute -right-2 -top-2 flex size-6 items-center justify-center rounded-full bg-red-600 text-xs text-white">×</button>
                </div>
            @endforeach
            @foreach ($newImages as $i => $file)
                <div class="relative" wire:key="n-{{ $i }}">
                    <img src="{{ $file->temporaryUrl() }}" alt="" class="size-20 rounded-lg object-cover">
                    <button type="button" wire:click="removeNewImage({{ $i }})" aria-label="{{ __('Remove') }}"
                        class="absolute -right-2 -top-2 flex size-6 items-center justify-center rounded-full bg-red-600 text-xs text-white">×</button>
                </div>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-3 border-t border-zinc-100 pt-5">
        <button type="submit" wire:loading.attr="disabled"
            class="rounded-xl bg-sf-button px-5 py-2.5 text-sm font-semibold text-sf-button-text shadow-sm disabled:opacity-60">
            {{ $productId ? __('Save & resubmit') : __('Submit for approval') }}
        </button>
        <a href="{{ route('account.listings') }}" class="text-sm font-semibold text-zinc-500 hover:text-brand">{{ __('Cancel') }}</a>
    </div>
</form>
