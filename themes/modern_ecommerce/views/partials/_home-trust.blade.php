{{--
    Home page — trust strip.
    Included by views/index.blade.php, which holds the page data; the variables it
    prepares are in scope here.
--}}
    {{-- Trust strip --}}
    <section class="border-y border-gray-100 bg-[#f8f9fa]">
        <div class="mx-auto grid max-w-[1400px] grid-cols-2 gap-6 px-4 py-10 sm:px-8 lg:grid-cols-4">
            @foreach ([
                ['n' => 1, 'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_1_title', __('Free shipping')), 'text' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_1_text', __('On orders over the minimum'))],
                ['n' => 2, 'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_2_title', __('Easy returns')), 'text' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_2_text', __('7-day exchange policy'))],
                ['n' => 3, 'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_3_title', __('Secure payment')), 'text' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_3_text', __('Protected checkout'))],
                ['n' => 4, 'title' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_4_title', __('Support')), 'text' => \App\Support\SiteEditor::text('modern_ecommerce', 'trust_4_text', __('Here to help, every day'))],
            ] as $item)
                <div class="flex flex-col gap-1.5">
                    <span class="text-[0.65rem] font-black uppercase tracking-[0.25em] text-[var(--me-accent)]" {!! \App\Support\SiteEditor::attr('theme_modern_ecommerce_trust_'.$item['n'].'_title') !!}>{{ $item['title'] }}</span>
                    <span class="text-sm font-medium text-gray-600" {!! \App\Support\SiteEditor::attr('theme_modern_ecommerce_trust_'.$item['n'].'_text') !!}>{{ $item['text'] }}</span>
                </div>
            @endforeach
        </div>
    </section>
