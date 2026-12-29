<div class="max-w-[1600px] w-full mx-auto flex-1">

    <style>
        /* Jodit editor fixed height — no resize on click */
        .jodit-fixed-wrap .jodit-container,
        .jodit-fixed-wrap .jodit-wysiwyg_wrap,
        .jodit-fixed-wrap .jodit-workplace,
        .jodit-fixed-wrap .jodit-wysiwyg {
            height: 180px !important;
            min-height: 180px !important;
            max-height: 180px !important;
            resize: none !important;
            overflow-y: auto !important;
        }

        .jodit-fixed-wrap .jodit-container {
            border-radius: 6px;
        }
    </style>

    @push('page-header-actions')
        @if (\App\Support\Features::settingAvailable('additional_data_posts_enabled'))
            <label class="inline-flex items-center gap-2 rounded-md border border-zinc-200 bg-white px-3 py-1.5 text-sm text-zinc-600 cursor-pointer">
                <input type="checkbox" onclick="Livewire.dispatch('toggle-additional-data')" @checked(\App\Models\Setting::postAdditionalDataEnabled()) class="rounded border-zinc-300 text-primary" />
                Additional Data
            </label>
        @endif
        <flux:button variant="ghost" size="sm" class="admin-back-btn" icon="arrow-left" href="{{ route('admin.posts') }}" wire:navigate>Back</flux:button>
    @endpush

    <div class="flex gap-5 items-start max-lg:flex-col max-lg:items-stretch">

        {{-- ── MAIN ── --}}
        <div class="flex-1 min-w-0 space-y-5">
        <x-admin-section-card variant="postbox" persist-key="post-details" title="Post Details" :collapsed="false">

            <x-admin-locale-tabs>
                @foreach (\App\Support\Locale::translatable() as $language)
                    <x-admin-locale-panel :code="$language->code" class="space-y-3">
                        <flux:field>
                            <flux:label :badge="$language->code">
                                Title
                                @if ($language->code === $this->primaryLocale)<span class="text-red-500 ml-0.5">*</span>@endif
                            </flux:label>
                            <flux:input wire:model.live.debounce.400ms="title.{{ $language->code }}"
                                placeholder="{{ $language->code === $this->primaryLocale ? 'Post title' : 'Post title ('.($language->native_name ?: $language->name).')' }}" />
                            @if ($language->code === $this->primaryLocale)<flux:error name="title.{{ $language->code }}" />@endif
                        </flux:field>
                    </x-admin-locale-panel>
                @endforeach

                    <flux:field>
                        <flux:label>Slug<x-field-hint text="Auto-generated from the primary language's title as you type — edit it if you'd like a different one" /></flux:label>
                        <flux:input wire:model.live.debounce.400ms="slug" placeholder="auto-generated-from-title" />
                        @if ($slugAvailable === false)
                            <p class="text-xs text-red-500 mt-1 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-red-500 inline-block"></span>This slug is already taken</p>
                        @elseif ($slugAvailable === true && $slug !== '')
                            <p class="text-xs text-green-600 mt-1 flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-green-500 inline-block"></span>This slug is available</p>
                        @endif
                        <flux:error name="slug" />
                    </flux:field>
                    <flux:field>
                        <flux:label>Category</flux:label>
                        <flux:select wire:model="category_id">
                            <flux:select.option value="">No category</flux:select.option>
                            @foreach ($this->categories as $cat)
                                <flux:select.option :value="$cat->id">
                                    {{ $cat->getTranslation('name', \App\Support\Locale::primary(), false) }}
                                </flux:select.option>
                            @endforeach
                        </flux:select>
                    </flux:field>
            </x-admin-locale-tabs>
        </x-admin-section-card>

        {{-- Additional Data: Description — rich editor --}}
        @if (\App\Support\Features::settingAvailable('additional_data_posts_enabled') && \App\Models\Setting::postAdditionalDataEnabled())
            <x-admin-section-card variant="postbox" persist-key="post-additional-data" title="Additional Data"
                description="Short summary for blog listings, plus optional rich-text content for the post page. The full post body is built separately in the page builder."
                :collapsed="false">
                <x-admin-locale-tabs>
                    @foreach (\App\Support\Locale::translatable() as $language)
                        <x-admin-locale-panel :code="$language->code" class="space-y-3">
                            <flux:field>
                                <flux:label :badge="$language->code">Short description</flux:label>
                                <flux:textarea wire:model="short_description.{{ $language->code }}" rows="3"
                                    maxlength="300"
                                    placeholder="{{ $language->code === $this->primaryLocale ? 'A short summary for blog cards (up to 300 characters)' : 'Short description ('.($language->native_name ?: $language->name).')' }}" />
                                <flux:description>Shown as the post summary in the blog list and below the title on the post page. Up to 300 characters.</flux:description>
                                @if ($language->code === $this->primaryLocale)<flux:error name="short_description.{{ $language->code }}" />@endif
                            </flux:field>
                            <flux:field>
                                <flux:label :badge="$language->code">Description</flux:label>
                                <livewire:jodit-text-editor wire:model="description.{{ $language->code }}"
                                    :options="['height' => 220]" :identifier="'post-description'.$language->code"
                                    wire:key="post-description-{{ $language->code }}" />
                                @if ($language->code === $this->primaryLocale)<flux:error name="description.{{ $language->code }}" />@endif
                            </flux:field>
                        </x-admin-locale-panel>
                    @endforeach
                </x-admin-locale-tabs>
            </x-admin-section-card>
        @endif

        @include('partials._admin-seo-fields', ['seoCardVariant' => 'postbox', 'seoPersistKey' => 'post-seo'])

        <div class="flex items-center gap-3 flex-wrap">
            <x-admin-save-button :label="$postId ? 'Update Post' : 'Create Post'" />
        </div>
        </div>

        {{-- ── SIDEBAR ── --}}
        <div class="w-[320px] max-lg:w-full shrink-0 space-y-5">

            {{-- Tags — product-typed and post-typed pools, no legacy (App\Models\Tag) --}}
            @if (\App\Support\Features::enabled('tags'))
            <x-admin-section-card variant="postbox" persist-key="post-tags" title="Tags" :collapsed="false"
                description="Label this post for filtering and search.">
                <div
                    x-data="{
                        tagIds: @entangle('tag_ids'),
                        allTags: @js($this->tags->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->getTranslation('name', \App\Support\Locale::primary(), false)])),
                        query: '',
                        open: false,
                        panelStyle: '',
                        get filtered() {
                            const q = this.query.trim().toLowerCase();
                            return this.allTags.filter(t => !this.tagIds.includes(t.id) && (!q || t.name.toLowerCase().includes(q)));
                        },
                        get selected() {
                            return this.tagIds.map(id => this.allTags.find(t => t.id === id)).filter(Boolean);
                        },
                        updatePosition() {
                            this.$nextTick(() => {
                                const trigger = this.$refs.tagBox;
                                if (!trigger) return;
                                const rect = trigger.getBoundingClientRect();
                                this.panelStyle = `top:${rect.bottom + 4}px; left:${rect.left}px; width:${rect.width}px;`;
                            });
                        },
                        openDropdown() {
                            this.open = true;
                            this.updatePosition();
                        },
                        addTag(id) {
                            if (!this.tagIds.includes(id)) this.tagIds.push(id);
                            this.query = '';
                            this.$refs.tagSearch.focus();
                        },
                        removeTag(id) {
                            this.tagIds = this.tagIds.filter(existing => existing !== id);
                        },
                        init() {
                            const handler = (e) => {
                                if (!this.$refs.tagSearch || !document.body.contains(this.$refs.tagSearch)) {
                                    document.removeEventListener('click', handler);
                                    return;
                                }
                                if (!this.open) return;
                                if (this.$refs.tagBox && this.$refs.tagBox.contains(e.target)) return;
                                if (e.target.closest('[data-tag-panel]')) return;
                                this.open = false;
                            };
                            document.addEventListener('click', handler);
                            window.addEventListener('resize', () => this.open && this.updatePosition());
                            window.addEventListener('scroll', () => this.open && this.updatePosition(), true);
                        },
                    }"
                    class="relative"
                >
                    <div x-ref="tagBox" @click="$refs.tagSearch.focus()"
                        class="flex flex-wrap items-center gap-1.5 min-h-9 w-full rounded-lg border border-zinc-200 px-2 py-1.5 cursor-text focus-within:border-indigo-400 focus-within:ring-2 focus-within:ring-indigo-100 transition-all">
                        <template x-for="tag in selected" :key="tag.id">
                            <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 pl-2.5 pr-1.5 py-1 text-xs font-medium text-indigo-700">
                                <span x-text="tag.name"></span>
                                <button type="button" @click.stop="removeTag(tag.id)"
                                    class="rounded-full p-0.5 hover:bg-indigo-100 transition-colors">
                                    <flux:icon name="x-mark" variant="micro" class="size-3" />
                                </button>
                            </span>
                        </template>

                        <input type="text" x-ref="tagSearch" x-model="query" @focus="openDropdown()" @input="open = true; updatePosition()"
                            placeholder="Search tags…"
                            class="flex-1 min-w-25 border-0 p-0.5 text-sm outline-none focus:ring-0" />
                    </div>

                    <template x-teleport="body">
                        <div data-tag-panel x-show="open && filtered.length" x-cloak x-transition :style="panelStyle"
                            class="fixed z-50 max-h-56 overflow-y-auto rounded-lg border border-zinc-200 bg-white shadow-lg py-1">
                            <template x-for="tag in filtered" :key="tag.id">
                                <button type="button" @click="addTag(tag.id)"
                                    class="block w-full px-3 py-1.5 text-left text-sm text-zinc-700 hover:bg-zinc-50 transition-colors"
                                    x-text="tag.name"></button>
                            </template>
                        </div>
                    </template>

                    <p x-show="open && query && !filtered.length" x-cloak class="mt-1 text-xs text-zinc-400">
                        No matching tags.
                    </p>

                    @if ($this->tags->isEmpty())
                        <p class="mt-1 text-xs text-zinc-400">No tags yet — create one from Tags first.</p>
                    @endif
                </div>
                <flux:error name="tag_ids" />
            </x-admin-section-card>
            @endif

            {{-- Thumbnail Image --}}
            <x-admin-section-card variant="postbox" persist-key="post-thumbnail" title="Thumbnail Image" :collapsed="false"
                description="Shown in post listings and social shares. Recommended 1200×675px.">
                <x-media-picker model="featured_image" label="" size-hint="1200 × 675" placeholder="Select thumbnail image"
                    :picker-id="$featuredImagePickerId" mimes="jpg,jpeg,png,webp,avif" only-images dropzone />
            </x-admin-section-card>

            {{-- Video (played by themes that support it, e.g. "Video") --}}
            <x-admin-section-card variant="postbox" persist-key="post-video" title="Video" :collapsed="false"
                description="Optional. {{ \App\Support\MediaRules::describe('video') }} (change under Media Library → Upload Settings). Shown as the player on themes built for video.">
                <div wire:key="post-video-field" x-data="{ progress: 0, busy: false }"
                    x-on:livewire-upload-start="busy = true; progress = 0"
                    x-on:livewire-upload-finish="busy = false"
                    x-on:livewire-upload-error="busy = false"
                    x-on:livewire-upload-progress="progress = $event.detail.progress"
                    class="space-y-3">
                    @if ($videoUpload)
                        <p class="text-sm text-zinc-600">{{ $videoUpload->getClientOriginalName() }} — will be uploaded on save.</p>
                    @elseif ($video_path)
                        <video src="/storage/{{ ltrim($video_path, '/') }}" controls preload="metadata" class="aspect-video w-full rounded-lg bg-black"></video>
                    @endif

                    <input type="file" wire:model="videoUpload" accept="{{ \App\Support\MediaRules::accept(['video']) }}"
                        class="block w-full text-sm text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-zinc-200">

                    <div x-show="busy" x-cloak class="h-1.5 w-full overflow-hidden rounded bg-zinc-200">
                        <div class="h-full bg-blue-600 transition-all" :style="`width: ${progress}%`"></div>
                    </div>

                    @error('videoUpload') <p class="text-sm text-rose-600">{{ $message }}</p> @enderror

                    @if ($videoUpload || $video_path)
                        <button type="button" wire:click="removeVideo" class="text-sm font-medium text-rose-600 hover:underline">Remove video</button>
                    @endif
                </div>
            </x-admin-section-card>

            <livewire:admin.media-library.picker-modal key="posts-form-picker-modal" />

        </div>

    </div>
</div>
