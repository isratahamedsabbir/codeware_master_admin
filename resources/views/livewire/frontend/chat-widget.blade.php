<div
    x-data="{
        storageKey: 'chat-widget-token',
        init() {
            const token = localStorage.getItem(this.storageKey);
            if (token) {
                $wire.resume(token);
            }
        }
    }"
    x-on:chat-widget-verified.window="localStorage.setItem('chat-widget-token', $event.detail.token)"
    class="fixed bottom-5 right-5 z-50"
    {{-- Re-pointing --color-primary scopes the admin-chosen color to every bg-primary/text-primary inside the widget. --}}
    @if ($widgetColor) style="--color-primary: {{ $widgetColor }}" @endif
>
    {{-- Bubble button. data-chat-toggle is the hook the on-demand loader in
         frontend/partials/_chat-widget.blade.php dispatches the visitor's own
         click against, so the panel opens on the click that loaded it. --}}
    <button type="button" wire:click="toggle" data-chat-toggle
        class="flex items-center justify-center size-14 rounded-full bg-primary text-white shadow-lg transition hover:opacity-90"
        aria-label="{{ __('Open chat') }}">
        @if ($isOpen)
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        @else
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
            </svg>
        @endif
    </button>

    {{-- Panel --}}
    @if ($isOpen)
        <div class="absolute bottom-[calc(100%+0.75rem)] right-0 w-[22rem] max-w-[90vw] rounded-card bg-white shadow-2xl border border-zinc-100 overflow-hidden flex flex-col" style="max-height: 32rem;">

            <div class="bg-primary px-4 py-3 text-white shrink-0">
                <p class="font-semibold text-sm">{{ __('Chat with us') }}</p>
                @if ($step === 'chat' && $adminName)
                    <p class="text-xs text-white/80">{{ __('Chatting with :name', ['name' => $adminName]) }}</p>
                @else
                    <p class="text-xs text-white/80">{{ __("We're online — ask us anything.") }}</p>
                @endif
            </div>

            {{-- Step: name + email --}}
            @if ($step === 'form')
                <form wire:submit="requestOtp" class="p-4 space-y-3 overflow-y-auto">
                    <flux:field>
                        <flux:label>{{ __('Your Name') }}</flux:label>
                        <flux:input wire:model="name" placeholder="{{ __('Jane Doe') }}" autocomplete="name" />
                        <flux:error name="name" />
                    </flux:field>
                    <flux:field>
                        <flux:label>{{ __('Email') }}</flux:label>
                        <flux:input type="email" wire:model="email" placeholder="jane@example.com" autocomplete="email" />
                        <flux:error name="email" />
                    </flux:field>
                    <button type="submit" wire:loading.attr="disabled" wire:target="requestOtp"
                        class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60">
                        <span wire:loading.remove wire:target="requestOtp">{{ __('Send verification code') }}</span>
                        <span wire:loading wire:target="requestOtp">{{ __('Sending...') }}</span>
                    </button>
                </form>
            @endif

            {{-- Step: OTP --}}
            @if ($step === 'otp')
                <form wire:submit="verifyOtp" class="p-4 space-y-3 overflow-y-auto">
                    <p class="text-xs text-zinc-500">
                        {{ __('We sent a 6-digit code to :email.', ['email' => $email]) }}
                    </p>
                    <flux:field>
                        <flux:label>{{ __('Verification Code') }}</flux:label>
                        <flux:input wire:model="otp" inputmode="numeric" maxlength="6" placeholder="123456" class="tracking-widest text-center font-mono" />
                        <flux:error name="otp" />
                    </flux:field>
                    <button type="submit" wire:loading.attr="disabled" wire:target="verifyOtp"
                        class="w-full rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60">
                        <span wire:loading.remove wire:target="verifyOtp">{{ __('Verify & Start Chat') }}</span>
                        <span wire:loading wire:target="verifyOtp">{{ __('Verifying...') }}</span>
                    </button>
                    <div class="flex justify-between text-xs">
                        <button type="button" wire:click="changeEmail" class="text-zinc-400 hover:text-zinc-600">
                            {{ __('Change email') }}
                        </button>
                        <button type="button" wire:click="resendOtp" class="text-primary hover:underline">
                            {{ __('Resend code') }}
                        </button>
                    </div>
                </form>
            @endif

            {{-- Step: chat --}}
            @if ($step === 'chat')
                <div class="flex-1 min-h-0 overflow-y-auto px-4 py-3 space-y-2 bg-zinc-50" wire:poll.3s
                    x-data x-init="
                        const down = () => $el.scrollTop = $el.scrollHeight;
                        down();
                        new MutationObserver(() => $nextTick(down)).observe($el, { childList: true });
                    ">
                    @forelse ($this->messages as $message)
                        @php $mine = $message->sender_id === $guestUserId; @endphp
                        <div wire:key="cw-{{ $message->id }}" class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[80%] overflow-hidden rounded-2xl text-sm shadow-sm {{ $mine ? 'bg-primary text-white rounded-br-sm' : 'bg-white text-zinc-800 ring-1 ring-zinc-200 rounded-bl-sm' }}">
                                @if ($url = $message->imageUrl())
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="block">
                                        <img src="{{ $url }}" alt="{{ __('Photo') }}" loading="lazy" decoding="async" class="block max-h-56 w-full object-cover">
                                    </a>
                                @endif
                                @if ($message->body !== '')
                                    <div class="whitespace-pre-wrap break-words px-3.5 py-2">{{ $message->body }}</div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-zinc-400 text-center py-6">{{ __("Say hello — we'll reply shortly.") }}</p>
                    @endforelse
                </div>
                <form wire:submit="sendMessage" class="shrink-0 border-t border-zinc-100 bg-white px-3 pb-3 pt-2.5" x-data="{ sizeError: '' }">
                    @if ($image)
                        <div class="mb-2 inline-flex items-center gap-2 rounded-xl bg-zinc-100 p-1.5 pr-2">
                            <img src="{{ $image->temporaryUrl() }}" alt="" class="size-12 rounded-lg object-cover">
                            <button type="button" wire:click="removeImage" class="rounded-full p-1 text-zinc-500 hover:bg-zinc-200" aria-label="{{ __('Remove picture') }}">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" /></svg>
                            </button>
                        </div>
                    @endif
                    <div wire:loading wire:target="image" class="mb-2 text-xs text-zinc-500">{{ __('Uploading picture…') }}</div>
                    <div class="flex items-end gap-1.5 rounded-2xl border border-zinc-200 bg-zinc-50 p-1.5 transition focus-within:border-primary focus-within:bg-white focus-within:shadow-sm">
                        <label class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-xl text-zinc-500 transition hover:bg-zinc-200/70 hover:text-primary" title="{{ __('Attach a picture (max 5 MB)') }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" /><circle cx="8.5" cy="8.5" r="1.5" /><polyline points="21 15 16 10 5 21" /></svg>
                            <input type="file" wire:model="image" accept="image/jpeg,image/png,image/gif,image/webp" class="hidden"
                                x-on:change.capture="
                                    sizeError = '';
                                    if ($event.target.files[0] && $event.target.files[0].size > 5 * 1024 * 1024) {
                                        sizeError = '{{ __('The image must not be larger than 5 MB.') }}';
                                        $event.target.value = '';
                                        $event.stopImmediatePropagation();
                                    }
                                ">
                        </label>
                        <textarea wire:model="messageBody" rows="1" placeholder="{{ __('Type a message...') }}"
                            class="max-h-28 min-h-9 flex-1 resize-none border-0 bg-transparent px-1 py-2 text-sm text-zinc-800 placeholder-zinc-400 focus:outline-none focus:ring-0"
                            x-on:keydown.enter.prevent="if (!$event.shiftKey) { $wire.sendMessage(); }"
                            x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 112) + 'px'"></textarea>
                        <button type="submit" wire:loading.attr="disabled" wire:target="sendMessage,image"
                            class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-sm transition hover:opacity-90 active:scale-95 disabled:opacity-60" aria-label="{{ __('Send') }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13" />
                                <polygon points="22 2 15 22 11 13 2 9 22 2" />
                            </svg>
                        </button>
                    </div>
                    <p x-show="sizeError" x-cloak x-text="sizeError" class="mt-1.5 text-xs font-medium text-red-500"></p>
                    @error('image') <p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                    @error('messageBody') <p class="mt-1.5 text-xs font-medium text-red-500">{{ $message }}</p> @enderror
                </form>
            @endif
        </div>
    @endif
</div>
