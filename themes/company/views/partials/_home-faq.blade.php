@if ($faqs->isNotEmpty())
    <section id="faq" class="co-section">
        <div class="co-wrap grid gap-10 lg:grid-cols-[minmax(0,1fr)_minmax(0,43rem)]">
            <div>
                @include('theme-company::partials._heading', ['key' => 'faq', 'eyebrow' => __('FAQs'), 'title' => __("Questions?\nStart here."), 'text' => __('Here are a few things you might want to know.')])
                <a href="#contact" class="co-btn co-btn-line mt-7">{{ __('Ask us a question') }} @include('theme-company::partials._arrow')</a>
            </div>

            <div class="space-y-3">
                @foreach ($faqs as $faq)
                    <details class="co-faq" name="co-faq" @if ($loop->first) open @endif>
                        <summary>{{ $faq['question'] }}<svg viewBox="0 0 24 24" class="fill-none stroke-current" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></summary>
                        <p class="co-text whitespace-pre-line px-6 pb-6 text-[15px]">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endif
