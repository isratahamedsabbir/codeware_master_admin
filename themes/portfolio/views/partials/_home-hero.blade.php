{{--
    Home page — hero.
    Included by views/index.blade.php, which reads the settings and prepares the
    variables ($services, $projects, …) used here.
--}}
        {{-- Hero --}}
        {{-- The first few skills, for the at-a-glance stack under the buttons and beside the portrait. --}}
        {{-- Their own list (editable on the page); until there is one, the first few skills. --}}
        @php($coreStack = \Themes\Portfolio\Support\PortfolioProfile::coreStack())
        @php($stack = $coreStack->isNotEmpty() ? $coreStack : $skillGroups->flatten(1)->filter(fn ($skill) => filled($skill['name'] ?? null))->take(6)->values())
        <section id="home" class="pf-grid-bg relative overflow-hidden px-6 pt-28 pb-14 sm:pt-32 sm:pb-20">
            {{-- Two coloured blooms behind the copy and the portrait. Decorative
                 only, so they are hidden from assistive tech. --}}
            <div class="pf-glow pointer-events-none absolute -top-32 -left-24 h-105 w-105 rounded-full opacity-60" aria-hidden="true"></div>
            <div class="pf-glow pointer-events-none absolute -right-32 -bottom-40 h-130 w-130 rounded-full opacity-40" aria-hidden="true"></div>

            <div class="relative mx-auto grid max-w-6xl items-center gap-10 lg:grid-cols-[1.15fr_0.85fr] lg:gap-12">
                {{-- Copy --}}
                <div class="text-center lg:text-left">
                    @if ($profile['availability'])
                        <span class="pf-badge pf-mono pf-animate mb-7 px-4 py-2 text-[11px] font-medium tracking-wide" style="animation-delay:60ms">
                            <span class="pf-pulse-dot h-1.5 w-1.5 rounded-full"></span>
                            <span{!! $edit('theme_portfolio_availability') !!}>{{ $profile['availability'] }}</span>
                        </span>
                    @endif

                    <h1 class="pf-heading pf-animate text-4xl leading-[1.08] font-bold sm:text-5xl lg:text-6xl" style="animation-delay:140ms">
                        <span class="pf-mono block text-base font-normal text-(--pf-text-muted) sm:text-lg">Hi, I'm</span>
                        <span class="pf-typewriter pf-gradient-text mt-2 block whitespace-nowrap"{!! $edit('theme_portfolio_name') !!}>{{ $profile['name'] }}</span>
                    </h1>

                    @if ($profile['role'])
                        <p class="pf-animate pf-mono mt-5 text-sm font-medium tracking-wide text-(--pf-primary) sm:text-base" style="animation-delay:220ms"{!! $edit('theme_portfolio_hero_title') !!}>
                            {{ $profile['role'] }}
                        </p>
                    @endif

                    @if ($profile['tagline'])
                        <p class="pf-animate mx-auto mt-6 max-w-xl text-base text-(--pf-text-muted) sm:text-lg lg:mx-0" style="animation-delay:300ms"{!! $edit('theme_portfolio_hero_tagline') !!}>
                            {{ $profile['tagline'] }}
                        </p>
                    @endif

                    @if ($profile['location'])
                        <p class="pf-animate pf-mono mt-5 inline-flex items-center gap-2 text-xs text-(--pf-text-muted)" style="animation-delay:340ms">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-6.1-7-11a7 7 0 0 1 14 0c0 4.9-7 11-7 11z" />
                                <circle cx="12" cy="10" r="2.5" />
                            </svg>
                            <span{!! $edit('theme_portfolio_location') !!}>{{ $profile['location'] }}</span>
                        </p>
                    @endif

                    <div class="pf-animate mt-9 flex flex-wrap items-center justify-center gap-3 lg:justify-start" style="animation-delay:400ms">
                        <a href="{{ $projects->isNotEmpty() ? '#projects' : '#experience' }}" class="pf-btn-solid px-7 py-3 text-sm">
                            {{ $projects->isNotEmpty() ? 'View Projects' : 'View Experience' }}
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="5" y1="12" x2="19" y2="12" />
                                <polyline points="12 5 19 12 12 19" />
                            </svg>
                        </a>

                        @if ($profile['resume_url'])
                            <a href="{{ $profile['resume_url'] }}" target="_blank" rel="noopener" class="pf-btn-outline px-7 py-3 text-sm">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                </svg>
                                <span{!! $edit('theme_portfolio_resume_label') !!}>{{ $profile['resume_label'] }}</span>
                            </a>
                        @endif

                        <a href="#contact" class="pf-btn-outline px-7 py-3 text-sm">Contact Me</a>
                    </div>

                    @if ($stack->isNotEmpty())
                        <div class="pf-stack pf-animate" style="animation-delay:440ms">
                            <span class="pf-stack-label pf-mono">Core stack</span>
                            <ul{!! $editList('theme_portfolio_core_stack', 'stack item', [$fT('name', 'Name'), $fT('icon', 'Icon')], 10, ['name' => 'New item', 'icon' => '⭐']) !!}>
                                @foreach ($stack as $skill)
                                    <li{!! $coreStack->isNotEmpty() ? $editRow($skill['_i']) : '' !!}>@if (filled($skill['icon'] ?? null))<span aria-hidden="true">{{ $skill['icon'] }}</span>@endif{{ $skill['name'] }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($socials->isNotEmpty())
                        <div class="pf-animate mt-9 flex justify-center lg:justify-start" style="animation-delay:480ms">
                            @include('theme-portfolio::partials._social-links', ['variant' => 'row'])
                        </div>
                    @endif
                </div>

                {{-- Portrait. A photo when one is set, the owner's initials when
                     not � never a broken <img decoding="async"> and never a stock silhouette. --}}
                <div class="pf-animate relative mx-auto w-full max-w-sm lg:max-w-none" style="animation-delay:240ms">
                    <div class="pf-glow pointer-events-none absolute inset-4 rounded-full opacity-70" aria-hidden="true"></div>

                    <div class="pf-photo-frame relative aspect-4/5 overflow-hidden rounded-3xl"{!! \App\Support\SiteEditor::image('theme_portfolio_photo') !!}>
                        @if ($profile['photo'])
                            <img decoding="async" src="{{ $profile['photo'] }}" alt="{{ $profile['name'] }}" width="480" height="600"
                                class="h-full w-full object-cover" loading="eager" fetchpriority="high">
                        @else
                            {{-- No photo: a Laravel code window instead of bare initials. Decorative. --}}
                            <div class="pf-code" aria-hidden="true">
                                <div class="pf-code-bar"><i></i><i></i><i></i><span class="pf-mono">OrderController.php</span></div>
@verbatim
<pre class="pf-mono"><span class="c">// Thin controller, fat domain.</span>
<span class="k">public function</span> <span class="f">store</span>(<span class="t">StoreOrderRequest</span> <span class="v">$request</span>)
{
    <span class="v">$order</span> = <span class="t">DB</span>::<span class="f">transaction</span>(<span class="k">fn</span> () =>
        <span class="t">Order</span>::<span class="f">create</span>(<span class="v">$request</span>-><span class="f">validated</span>())
    );

    <span class="f">dispatch</span>(<span class="k">new</span> <span class="t">SendInvoice</span>(<span class="v">$order</span>));

    <span class="k">return</span> <span class="f">response</span>()-><span class="f">json</span>(
        <span class="k">new</span> <span class="t">OrderResource</span>(<span class="v">$order</span>), <span class="s">201</span>
    );
}</pre>
@endverbatim
                            </div>
                        @endif
                    </div>

                    {{-- Decoration on the portrait's edges; the same facts are readable in the copy column. --}}
                    <div class="pf-float pf-float-top pf-mono" aria-hidden="true"><b>201</b> Created</div>
                    @if ($stack->isNotEmpty())
                        <div class="pf-float pf-float-bottom" aria-hidden="true">
                            <span class="pf-float-icons">
                                @foreach ($stack->take(3) as $skill)
                                    <i>{{ ($skill['icon'] ?? '') ?: mb_substr($skill['name'], 0, 1) }}</i>
                                @endforeach
                            </span>
                            <span>{{ $stack->take(3)->pluck('name')->implode(' · ') }}</span>
                        </div>
                    @endif

                    {{-- A stat card overlapping the frame's bottom-left corner.
                         Only worth drawing when there is a stat to draw. --}}
                    @if ($stats->isNotEmpty())
                        @php($leadStat = $stats->first())
                        <div class="pf-card absolute -bottom-5 -left-4 hidden rounded-xl px-5 py-3.5 sm:block">
                            <div class="pf-heading text-2xl leading-none font-bold"{!! $edit('theme_portfolio_stats', $leadStat['_i'], 'value') !!}>{{ $leadStat['value'] }}</div>
                            <div class="pf-mono mt-1.5 text-[10px] tracking-wide text-(--pf-text-muted)"{!! $edit('theme_portfolio_stats', $leadStat['_i'], 'label') !!}>{{ $leadStat['label'] }}</div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Trust strip. A number with no unit is noise, so the label is part
                 of the row and a row missing either half is dropped upstream. --}}
            @if ($stats->isNotEmpty())
                <div class="relative mx-auto mt-14 max-w-6xl">
                    <div class="pf-card grid grid-cols-2 gap-y-8 rounded-2xl px-6 py-8 sm:grid-cols-4 sm:px-8"{!! $editList('theme_portfolio_stats', 'stat', [$fT('value', 'Value'), $fT('label', 'Label')], 4, ['value' => '0+', 'label' => 'New stat']) !!}>
                        {{-- One icon per position (at most four stats): experience, work, people, quality. --}}
                        @php($statIcons = [
                            '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18"/>',
                            '<path d="m12 3 9 5-9 5-9-5 9-5z"/><path d="m3 13 9 5 9-5"/>',
                            '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
                            '<circle cx="12" cy="9" r="6"/><path d="m8.5 14-1.5 7 5-3 5 3-1.5-7"/>',
                        ])
                        @foreach ($stats as $stat)
                            <div class="pf-stat"{!! $editRow($stat['_i']) !!}>
                                <span class="pf-stat-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $statIcons[$loop->index % 4] !!}</svg>
                                </span>
                                <div class="min-w-0">
                                    <div class="pf-heading text-2xl font-bold sm:text-3xl"{!! $edit('theme_portfolio_stats', $stat['_i'], 'value') !!}>{{ $stat['value'] }}</div>
                                    <div class="pf-mono mt-2 text-[10px] tracking-wider text-(--pf-text-muted) uppercase"{!! $edit('theme_portfolio_stats', $stat['_i'], 'label') !!}>{{ $stat['label'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
