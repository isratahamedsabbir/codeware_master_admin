<?php

namespace App\Livewire\Admin\Translations;

use App\Concerns\HasPerPage;
use App\Concerns\WithSearch;
use App\Models\Language;
use App\Models\Translation;
use App\Support\AdminActivity;
use App\Support\TranslationKeys;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Url;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasPerPage, WithPagination, WithSearch;

    /** Which language is being translated into. */
    #[Url(as: 'locale')]
    public string $localeFilter = '';

    /** all | untranslated | translated */
    #[Url]
    public string $filter = 'all';

    /** Where the text is shown: '' (anywhere) | website | admin */
    #[Url]
    public string $area = '';

    public ?string $deletingKey = null;

    public ?string $deletingGroup = null;

    #[Validate('required|string|max:191')]
    public string $newKey = '';

    public string $newGroup = '*';

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function updatedArea(): void
    {
        $this->resetPage();
    }

    public function updatedLocaleFilter(): void
    {
        $this->filter = 'all';
        $this->resetPage();
    }

    /**
     * Save one text as soon as its box is left. The list is not drawn again, so a text
     * just finished does not jump out of the "Not translated" list under the cursor.
     *
     * @return array{value: string, translated: int, total: int, missing: array<int, string>}|null
     */
    #[Renderless]
    public function saveValue(int $id, ?string $value): ?array
    {
        $row = Translation::find($id);

        if (! $row) {
            return null;
        }

        $value = trim((string) $value);

        if ((string) $row->value !== $value) {
            $row->update(['value' => $value === '' ? null : $value]);

            AdminActivity::log('updated', 'Translation ('.$row->locale.'): '.Str::limit($row->key, 80));
        }

        $stats = $this->stats(Language::where('code', $row->locale)->get())[$row->locale] ?? ['translated' => 0, 'total' => 0];

        return [
            'value' => $value,
            'translated' => $stats['translated'],
            'total' => $stats['total'],
            'missing' => $value === '' ? [] : $this->missingPlaceholders($row->key, $value),
        ];
    }

    /**
     * The :name style parts of a text that its translation left out. They are replaced
     * with a real name or number, so without them the sentence has a hole in it.
     *
     * @return array<int, string>
     */
    protected function missingPlaceholders(string $key, string $value): array
    {
        preg_match_all('/:[a-zA-Z_]+/', $key, $matches);

        return array_values(array_filter(array_unique($matches[0]), fn (string $part) => ! str_contains($value, $part)));
    }

    public function addKey(): void
    {
        $this->validateOnly('newKey');

        $key = trim($this->newKey);
        $group = trim($this->newGroup) ?: '*';

        $exists = Translation::where('group', $group)->where('key', $key)->exists();

        if ($exists) {
            $this->addError('newKey', __('That key already exists.'));

            return;
        }

        $default = Language::where('is_default', true)->value('code');

        foreach (Language::pluck('code') as $locale) {
            Translation::create([
                'group' => $group,
                'key' => $key,
                'locale' => $locale,
                'value' => $locale === $default ? $key : null,
            ]);
        }

        Translation::flushCache();
        AdminActivity::log('created', "Translation key: {$key}");

        $this->reset('newKey');
        $this->newGroup = '*';
        $this->dispatch('close-modal', name: 'translation-add');
        $this->dispatch('notify', message: __('Translation key added'));
    }

    public function confirmDelete(string $group, string $key): void
    {
        $this->deletingGroup = $group;
        $this->deletingKey = $key;
        $this->dispatch('open-modal', name: 'translation-delete');
    }

    public function delete(): void
    {
        if ($this->deletingKey !== null) {
            Translation::where('group', $this->deletingGroup)
                ->where('key', $this->deletingKey)
                ->delete();

            Translation::flushCache();
            AdminActivity::log('deleted', "Translation key: {$this->deletingKey}");

            $this->dispatch('notify', message: __('Translation key deleted'));
            $this->deletingKey = $this->deletingGroup = null;
        }

        $this->dispatch('close-modal', name: 'translation-delete');
    }

    /**
     * Pull newly added __() strings out of the codebase and into the table.
     */
    public function scan(): void
    {
        $before = Translation::distinct()->count('key');

        Artisan::call('translations:scan');

        $added = Translation::distinct()->count('key') - $before;

        AdminActivity::log('updated', 'Translations: scanned source for new keys');
        $this->dispatch('notify', message: $added > 0
            ? __(':count new texts added.', ['count' => $added])
            : __('Nothing new: every text is already in the list.'));
    }

    public function render()
    {
        $locales = Language::active()->ordered()->get();

        // No language in the address, or one that is gone: start with the first that
        // needs translating.
        if (! $locales->contains('code', $this->localeFilter)) {
            $this->localeFilter = (string) ($locales->firstWhere('code', '!=', TranslationKeys::LANGUAGE) ?? $locales->first())?->code;
        }

        $rows = $this->baseQuery()
            ->select('group', 'key')
            ->groupBy('group', 'key')
            ->orderBy('key')
            ->paginate($this->perPage);

        $this->ensureRows($rows->getCollection(), $locales->pluck('code'));

        return view('livewire.admin.translations.index', [
            'rows' => $rows,
            'cells' => $this->cellsFor($rows->getCollection()),
            'locales' => $locales,
            'current' => $locales->firstWhere('code', $this->localeFilter),
            'primary' => $locales->firstWhere('is_default', true),
            'stats' => $this->stats($locales),
            'newTexts' => TranslationKeys::newCount(),
        ])->layout('layouts.admin', ['title' => __('Translations')]);
    }

    protected function baseQuery(): Builder
    {
        return Translation::query()
            ->when($this->area === 'website', fn (Builder $q) => $q->whereIn('key', TranslationKeys::website()))
            ->when($this->area === 'admin', fn (Builder $q) => $q->whereNotIn('key', TranslationKeys::website()))
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('key', 'like', "%{$this->search}%")
                ->orWhere('value', 'like', "%{$this->search}%")))
            ->when(
                in_array($this->filter, ['translated', 'untranslated'], true) && $this->localeFilter !== '',
                fn (Builder $q) => $q->whereExists(fn ($sub) => $sub
                    ->from('translations as t2')
                    ->whereColumn('t2.key', 'translations.key')
                    ->whereColumn('t2.group', 'translations.group')
                    ->where('t2.locale', $this->localeFilter)
                    ->when(
                        $this->filter === 'untranslated',
                        fn ($sub) => $sub->where(fn ($w) => $w->whereNull('t2.value')->orWhere('t2.value', '')),
                        fn ($sub) => $sub->whereNotNull('t2.value')->where('t2.value', '!=', ''),
                    )),
            );
    }

    /**
     * Guarantee a row exists for every key/locale pair on this page, so each cell has an
     * id to bind to. Covers languages added before this screen learned to seed keys.
     *
     * @param  Collection<int, Translation>  $rows
     * @param  Collection<int, string>  $codes
     */
    protected function ensureRows(Collection $rows, Collection $codes): void
    {
        if ($rows->isEmpty() || $codes->isEmpty()) {
            return;
        }

        $existing = Translation::query()
            ->whereIn('key', $rows->pluck('key'))
            ->whereIn('locale', $codes)
            ->get(['group', 'key', 'locale'])
            ->map(fn ($row) => "{$row->group}|{$row->key}|{$row->locale}")
            ->flip();

        $missing = [];

        foreach ($rows as $row) {
            foreach ($codes as $code) {
                if (! $existing->has("{$row->group}|{$row->key}|{$code}")) {
                    $missing[] = [
                        'group' => $row->group,
                        'key' => $row->key,
                        'locale' => $code,
                        'value' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }

        if ($missing !== []) {
            Translation::insertOrIgnore($missing);
        }
    }

    /**
     * Cells for the current page indexed as [group|key][locale] => Translation.
     *
     * @param  Collection<int, Translation>  $rows
     * @return Collection<string, Collection<string, Translation>>
     */
    protected function cellsFor(Collection $rows): Collection
    {
        if ($rows->isEmpty()) {
            return collect();
        }

        return Translation::query()
            ->whereIn('key', $rows->pluck('key'))
            ->get()
            ->groupBy(fn (Translation $row) => "{$row->group}|{$row->key}")
            ->map(fn (Collection $group) => $group->keyBy('locale'));
    }

    /**
     * Per-locale completion counts for the summary strip.
     *
     * @param  Collection<int, Language>  $locales
     * @return array<string, array{translated: int, total: int, percent: int}>
     */
    protected function stats(Collection $locales): array
    {
        $total = Translation::distinct()->count('key');

        $translated = Translation::query()
            ->translated()
            ->selectRaw('locale, count(distinct `key`) as aggregate')
            ->groupBy('locale')
            ->pluck('aggregate', 'locale');

        return $locales->mapWithKeys(fn (Language $language) => [
            $language->code => [
                'translated' => (int) ($translated[$language->code] ?? 0),
                'total' => $total,
                'percent' => $total > 0 ? (int) floor(((int) ($translated[$language->code] ?? 0)) / $total * 100) : 0,
            ],
        ])->all();
    }
}
