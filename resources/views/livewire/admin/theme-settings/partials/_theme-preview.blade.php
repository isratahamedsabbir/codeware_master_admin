{{-- Miniature storefront mockup of one theme. Takes $slug, $preview (its colours)
     and $height; used by the live-theme panel and every theme card. --}}
<div class="relative {{ $height }} shrink-0 overflow-hidden {{ $preview['bg'] }} p-2.5 dark:bg-zinc-900" aria-hidden="true">
    <div class="flex h-full flex-col gap-1.5">

        @if (! in_array($slug, ['split', 'video', 'modern_ecommerce', 'news'], true))
        {{-- Nav bar --}}
        <div class="flex items-center justify-between rounded-md {{ $preview['nav'] }} px-2.5 py-1.5">
            <div class="flex items-center gap-1.5">
                <span class="size-2.5 rounded-sm bg-white/90"></span>
                <span class="h-1.5 w-8 rounded bg-white/40"></span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="h-1.5 w-6 rounded bg-white/30"></span>
                <span class="h-1.5 w-6 rounded bg-white/30"></span>
                <span class="h-1.5 w-6 rounded bg-white/30"></span>
            </div>
        </div>
        @endif

        @if ($slug === 'classic_ecommerce')
            {{-- Hero + "Shop now" --}}
            <div class="relative flex flex-1 items-end rounded-md bg-gradient-to-br {{ $preview['hero'] }} px-2.5 pb-2 pt-3">
                <span class="absolute left-2.5 top-2 h-1.5 w-16 rounded bg-white/50"></span>
                <span class="absolute left-2.5 top-3.5 h-1.5 w-24 rounded bg-white/70"></span>
                <span class="rounded bg-white px-2 py-0.5 text-[8px] font-bold uppercase {{ $preview['trim'] }}">Shop now</span>
            </div>
            {{-- Product tiles --}}
            <div class="grid grid-cols-4 gap-1.5">
                @foreach ([1, 2, 3, 4] as $tile)
                    <div class="flex flex-col items-center gap-1 rounded-md bg-white p-1.5">
                        <div class="w-full rounded-sm bg-zinc-200" style="height: 14px"></div>
                        <div class="h-1 w-5 rounded bg-zinc-300"></div>
                    </div>
                @endforeach
            </div>
        @elseif ($slug === 'modern_ecommerce')
            {{-- Light, airy storefront: white nav with a search pill, a soft
                 grey hero with a dark CTA, then a row of product tiles with
                 a red price accent. --}}
            <div class="flex items-center gap-2 rounded-md border border-zinc-200 bg-white px-2.5 py-1.5">
                <span class="size-2.5 rounded-sm bg-[#e63946]"></span>
                <span class="h-1.5 w-8 rounded bg-zinc-800"></span>
                <span class="mx-1 h-3 flex-1 rounded-full bg-zinc-100"></span>
                <span class="size-2.5 rounded-full bg-zinc-300"></span>
                <span class="size-2.5 rounded-full bg-zinc-300"></span>
            </div>
            <div class="relative flex flex-1 items-center rounded-md bg-gradient-to-br {{ $preview['hero'] }} px-3">
                <div class="space-y-1.5">
                    <span class="block h-1.5 w-20 rounded bg-white/80"></span>
                    <span class="block h-1.5 w-14 rounded bg-white/50"></span>
                    <span class="mt-1 inline-block rounded-full {{ $preview['cta'] }} px-2 py-0.5 text-[7px] font-bold uppercase">Shop now</span>
                </div>
                <span class="absolute right-3 top-1/2 size-10 -translate-y-1/2 rounded-full bg-white/40"></span>
            </div>
            <div class="grid grid-cols-4 gap-1.5">
                @foreach ([1, 2, 3, 4] as $tile)
                    <div class="rounded-md border border-zinc-200 bg-white p-1">
                        <div class="w-full rounded-sm bg-zinc-100" style="height: 14px"></div>
                        <div class="mt-1 h-1 w-6 rounded bg-[#e63946]/70"></div>
                    </div>
                @endforeach
            </div>
        @elseif ($slug === 'news')
            {{-- Newspaper front page: a serif masthead rule, a lead story
                 beside two small ones, then a row of headline lines. --}}
            <div class="flex flex-col items-center gap-1 rounded-md border-b-2 border-[#b91c1c] bg-white px-2.5 py-1.5">
                <span class="h-2 w-24 rounded-sm bg-zinc-800"></span>
                <span class="flex gap-2">
                    @foreach (range(1, 4) as $navItem)
                        <span class="h-1 w-6 rounded bg-zinc-300"></span>
                    @endforeach
                </span>
            </div>
            <div class="grid flex-1 grid-cols-3 gap-1.5">
                <div class="col-span-2 flex flex-col gap-1">
                    <div class="flex-1 rounded-sm bg-gradient-to-br {{ $preview['hero'] }}"></div>
                    <span class="h-1.5 w-full rounded bg-zinc-800"></span>
                    <span class="h-1.5 w-2/3 rounded bg-zinc-800"></span>
                </div>
                <div class="flex flex-col gap-1.5">
                    @foreach ([1, 2] as $story)
                        <div class="flex flex-1 flex-col gap-1">
                            <div class="flex-1 rounded-sm bg-zinc-200"></div>
                            <span class="h-1 w-full rounded bg-zinc-500"></span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-x-2 gap-y-1">
                @foreach (range(1, 4) as $line)
                    <span class="h-1 rounded bg-zinc-300"></span>
                @endforeach
            </div>
        @elseif ($slug === 'portfolio')
            {{-- Split portfolio hero: copy on the left, portrait on the right,
                 with the stat strip peeking below it. --}}
            <div class="flex flex-1 items-center gap-2 rounded-md border border-white/5 px-2.5 py-3">
                <div class="flex flex-1 flex-col items-start gap-1.5 text-left">
                    <span class="rounded-full bg-indigo-500/15 px-2 py-0.5 font-mono text-[8px] font-semibold text-indigo-300 ring-1 ring-indigo-500/30">
                        Available for work
                    </span>
                    <div class="h-1.5 w-16 rounded bg-zinc-600"></div>
                    <div class="h-1.5 w-20 rounded bg-gradient-to-r {{ $preview['hero'] }}"></div>
                    <div class="mt-0.5 flex gap-1">
                        <span class="rounded-full {{ $preview['cta'] }} px-1.5 py-0.5 text-[7px] font-semibold">Projects</span>
                        <span class="rounded-full border border-white/20 px-1.5 py-0.5 text-[7px] font-semibold text-zinc-300">CV</span>
                    </div>
                </div>
                <span class="h-14 w-11 shrink-0 rounded-md border border-white/10 bg-gradient-to-br from-indigo-500/30 to-cyan-400/20"></span>
            </div>
            <div class="flex justify-between gap-1 rounded-md border border-white/5 px-2 py-1.5">
                @foreach (range(1, 4) as $stat)
                    <span class="h-1 flex-1 rounded bg-zinc-700"></span>
                @endforeach
            </div>
        @elseif ($slug === 'split')
            {{-- Two-column sign-in: form on the left, artwork on the right. --}}
            <div class="-m-1 grid flex-1 grid-cols-2 gap-2">
                <div class="flex flex-col justify-center gap-1.5 px-4">
                    <span class="h-2 w-12 rounded-sm bg-white"></span>
                    <span class="mt-1 h-1.5 w-20 rounded bg-white/80"></span>
                    <span class="h-1 w-24 rounded bg-slate-600"></span>
                    <span class="mt-1 h-3.5 w-full rounded border border-slate-700 bg-[#0f172a]"></span>
                    <span class="h-3.5 w-full rounded border border-slate-700 bg-[#0f172a]"></span>
                    <span class="rounded {{ $preview['cta'] }} py-0.5 text-center text-[8px] font-bold">Sign in</span>
                </div>
                <div class="relative flex items-center justify-center rounded-md bg-gradient-to-br {{ $preview['hero'] }}">
                    <span class="size-16 rounded-full border-4 border-[#ff7a00]"></span>
                    <span class="absolute h-12 w-10 rotate-12 rounded-md bg-violet-600"></span>
                    <span class="absolute bottom-6 right-6 h-3 w-10 rounded-full bg-[#ffb703]"></span>
                </div>
            </div>
        @elseif ($slug === 'company')
            {{-- Software company: floating nav pill, centred headline and circling logos on navy, then cards. --}}
            <div class="flex flex-1 flex-col items-center justify-center gap-1.5 rounded-md bg-[#020f31] px-3">
                <span class="mb-1 h-2.5 w-3/5 rounded-full bg-[#26343b]"></span>
                <span class="h-2 w-28 rounded-sm bg-[#f6941c]"></span>
                <span class="h-2 w-20 rounded-sm bg-white"></span>
                <span class="mt-0.5 flex items-end gap-1.5">
                    @foreach ([-3, 0, 3, 0, -3] as $drop)
                        <span class="size-2.5 rounded-full {{ $drop === 3 ? 'bg-[#f6941c]' : 'bg-white' }}" style="transform: translateY({{ $drop }}px)"></span>
                    @endforeach
                </span>
            </div>
            <div class="grid grid-cols-3 gap-1.5">
                @foreach (range(1, 3) as $service)
                    <div class="flex flex-col gap-1 rounded-md border border-slate-200 p-1.5">
                        <span class="size-3 rounded-full bg-[#f6941c]/30"></span>
                        <span class="h-1 w-10 rounded bg-slate-700"></span>
                        <span class="h-1 w-14 rounded bg-slate-200"></span>
                    </div>
                @endforeach
            </div>
        @elseif ($slug === 'video')
            {{-- Video site: search bar, category chips, a grid of thumbnails. --}}
            <div class="flex items-center gap-2 px-1">
                <span class="flex h-3 w-4 items-center justify-center rounded-sm {{ $preview['cta'] }} text-[6px]">&#9654;</span>
                <span class="h-1.5 w-8 rounded bg-zinc-800"></span>
                <span class="mx-4 h-3 flex-1 rounded-full border border-zinc-200"></span>
                <span class="size-3 rounded-full bg-zinc-300"></span>
            </div>
            <div class="flex gap-1 px-1">
                <span class="h-2.5 w-7 rounded bg-zinc-900"></span>
                @foreach (range(1, 5) as $chip)
                    <span class="h-2.5 w-10 rounded bg-zinc-100"></span>
                @endforeach
            </div>
            <div class="grid flex-1 grid-cols-3 grid-rows-2 gap-1.5">
                @foreach (range(1, 6) as $video)
                    <div class="flex min-h-0 flex-col gap-0.5">
                        <div class="flex flex-1 items-center justify-center rounded bg-gradient-to-br {{ $preview['hero'] }} text-[7px] text-white">&#9654;</div>
                        <span class="h-1 w-3/4 rounded bg-zinc-300"></span>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Auth-style landing card --}}
            <div class="flex flex-1 flex-col items-center justify-center gap-2">
                <div class="w-3/4 rounded-md bg-white px-3 py-2.5 text-center shadow-sm">
                    <div class="mx-auto flex items-center justify-center gap-1.5">
                        <span class="size-3 rounded-sm bg-[#7cc242]"></span>
                        <span class="h-1.5 w-12 rounded bg-slate-300"></span>
                    </div>
                    <div class="mt-2 space-y-1">
                        <div class="h-1.5 w-full rounded bg-slate-200"></div>
                        <div class="h-1.5 w-full rounded bg-slate-200"></div>
                    </div>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="rounded bg-[#1e7bc4] px-3 py-1 text-[8px] font-bold text-white">Admin Login</span>
                    <span class="rounded bg-[#7cc242] px-3 py-1 text-[8px] font-bold text-white">Dealer Login</span>
                </div>
            </div>
        @endif
    </div>
</div>
