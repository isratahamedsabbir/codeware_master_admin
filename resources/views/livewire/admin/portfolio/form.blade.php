<div class="max-w-[1600px] w-full mx-auto flex-1">

    @push('page-header-actions')
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route($routes['list']) }}" wire:navigate>Back</flux:button>
    @endpush

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_22rem]">
    <x-admin-section-card variant="postbox" title="{{ $labels['one'] }} details" :collapsible="false" class="w-full">

        <x-admin-locale-tabs>
            @foreach (\App\Support\Locale::translatable() as $language)
                @php $isPrimary = $language->code === $this->primaryLocale; @endphp
                <x-admin-locale-panel :code="$language->code">
                    <flux:field>
                        <flux:label :badge="$language->code">Title @if ($isPrimary)<span class="text-red-500 ml-0.5">*</span>@endif</flux:label>
                        <flux:input wire:model.live.debounce.400ms="title.{{ $language->code }}" />
                        @if ($isPrimary)<flux:error name="title.{{ $language->code }}" />@endif
                    </flux:field>

                    <flux:field class="mt-4">
                        <flux:label :badge="$language->code">Short summary<x-field-hint text="One or two lines shown on the card." /></flux:label>
                        <flux:textarea wire:model="summary.{{ $language->code }}" rows="2" />
                        <flux:error name="summary.{{ $language->code }}" />
                    </flux:field>

                    <flux:field class="mt-4">
                        <flux:label :badge="$language->code">Description</flux:label>
                        <flux:textarea wire:model="description.{{ $language->code }}" rows="6" />
                    </flux:field>

                    @if ($isCaseStudy)
                        <flux:field class="mt-4">
                            <flux:label :badge="$language->code">The challenge</flux:label>
                            <flux:textarea wire:model="challenge.{{ $language->code }}" rows="4" />
                        </flux:field>
                        <flux:field class="mt-4">
                            <flux:label :badge="$language->code">Our solution</flux:label>
                            <flux:textarea wire:model="solution.{{ $language->code }}" rows="4" />
                        </flux:field>
                        <flux:field class="mt-4">
                            <flux:label :badge="$language->code">The result</flux:label>
                            <flux:textarea wire:model="result.{{ $language->code }}" rows="4" />
                        </flux:field>
                    @endif
                </x-admin-locale-panel>
            @endforeach

            <flux:field>
                <flux:label>Slug<x-field-hint text="Leave blank to auto-generate from the title." /></flux:label>
                <flux:input wire:model.live.debounce.400ms="slug" placeholder="auto-generated-from-title" />
                <flux:error name="slug" />
            </flux:field>
        </x-admin-locale-tabs>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <flux:field><flux:label>Client</flux:label><flux:input wire:model="client" placeholder="Acme Ltd" /><flux:error name="client" /></flux:field>
            <flux:field><flux:label>Category</flux:label><flux:input wire:model="category" placeholder="Web app, Branding…" /><flux:error name="category" /></flux:field>
            <flux:field><flux:label>Live link</flux:label><flux:input wire:model="project_url" placeholder="https://example.com" /><flux:error name="project_url" /></flux:field>
            <flux:field><flux:label>Completed on</flux:label><flux:input type="date" wire:model="completed_on" /><flux:error name="completed_on" /></flux:field>
            <flux:field><flux:label>Sort order<x-field-hint text="Lower numbers come first." /></flux:label><flux:input type="number" min="0" wire:model="sort_order" /><flux:error name="sort_order" /></flux:field>
            <flux:field class="sm:pt-7"><flux:checkbox wire:model="is_featured" label="Featured (listed first)" /></flux:field>
        </div>

        <div class="-mx-3 -mb-3 mt-4 flex items-center gap-3 flex-wrap rounded-b-[3px] border-t border-zinc-200 bg-zinc-50 px-3 py-3 dark:border-zinc-700 dark:bg-zinc-800/40">
            <x-admin-save-button :label="$itemId ? 'Update '.$labels['one'] : 'Create '.$labels['one']" />
        </div>
    </x-admin-section-card>

    {{-- Right column: the image sits beside the details, like the other admin forms. --}}
    <x-admin-section-card variant="postbox" title="Image" :collapsible="false" class="w-full">
        <x-media-picker model="featuredImage" label="Image" size-hint="1280 × 800" placeholder="Select an image from library" mimes="jpg,jpeg,png,webp,avif" only-images dropzone />
    </x-admin-section-card>
    </div>

    <livewire:admin.media-library.picker-modal key="portfolio-form-picker-modal" />
</div>
