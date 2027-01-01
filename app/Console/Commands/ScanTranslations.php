<?php

namespace App\Console\Commands;

use App\Models\Language;
use App\Models\Translation;
use App\Support\TranslationKeys;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ScanTranslations extends Command
{
    protected $signature = 'translations:scan
                            {--prune : Delete keys that no longer appear in the source}
                            {--dry-run : Report what would change without writing}';

    protected $description = 'Scan the codebase for __() strings and add any missing keys to the translations table';

    public function handle(): int
    {
        $locales = Language::pluck('code')->all();

        if ($locales === []) {
            $this->components->error('No languages found. Run `php artisan db:seed --class=LanguageSeeder` first.');

            return self::FAILURE;
        }

        $default = Language::where('is_default', true)->value('code') ?? $locales[0];
        $dryRun = (bool) $this->option('dry-run');

        $found = TranslationKeys::all();

        if ($found === []) {
            $this->components->warn('No translatable strings found.');

            return self::SUCCESS;
        }

        $this->components->info(sprintf(
            'Found %d unique key(s) across %d locale(s).',
            count($found),
            count($locales),
        ));

        $skipped = 0;
        $filled = 0;
        $rows = [];
        $stored = $shipped = [];

        foreach ($locales as $locale) {
            $stored[$locale] = Translation::where(['group' => '*', 'locale' => $locale])->pluck('value', 'key')->all();
            $shipped[$locale] = File::exists($file = lang_path("{$locale}.json"))
                ? (array) json_decode(File::get($file), true)
                : [];
        }

        foreach ($found as $key) {
            // The unique index is on a 191-char column; anything longer cannot be stored.
            if (mb_strlen($key) > 191) {
                $skipped++;
                $this->line("  <fg=yellow>too long, skipped:</> {$this->preview($key)}");

                continue;
            }

            foreach ($locales as $locale) {
                if (array_key_exists($key, $stored[$locale])) {
                    // A blank cell whose translation ships in lang/ gets it, so the
                    // editor shows what the site really prints.
                    if (blank($stored[$locale][$key]) && filled($shipped[$locale][$key] ?? null)) {
                        $filled++;

                        if (! $dryRun) {
                            Translation::where(['group' => '*', 'locale' => $locale])
                                ->whereRaw('BINARY `key` = ?', [$key])
                                ->update(['value' => $shipped[$locale][$key]]);
                        }
                    }

                    continue;
                }

                $rows[] = [
                    'group' => '*',
                    'key' => $key,
                    'locale' => $locale,
                    // The shipped translation, else the key itself for the default
                    // locale; the rest start blank and show up as untranslated.
                    'value' => $shipped[$locale][$key] ?? ($locale === $default ? $key : null),
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        $created = count($rows);

        if (! $dryRun) {
            foreach (array_chunk($rows, 500) as $chunk) {
                Translation::insertOrIgnore($chunk);
            }
        }

        $pruned = $this->option('prune') ? $this->prune($found, $dryRun) : 0;

        if (! $dryRun) {
            Translation::flushCache();
            TranslationKeys::flush();
        }

        $this->newLine();
        $this->components->twoColumnDetail('Rows added', (string) $created);
        $this->components->twoColumnDetail('Blank rows filled from lang/', (string) $filled);

        if ($this->option('prune')) {
            $this->components->twoColumnDetail('Rows pruned', (string) $pruned);
        }

        if ($skipped > 0) {
            $this->components->twoColumnDetail('Keys skipped (over 191 chars)', (string) $skipped);
        }

        if ($dryRun) {
            $this->components->warn('Dry run — nothing was written.');
        }

        return self::SUCCESS;
    }

    /**
     * Remove rows whose key is no longer referenced anywhere in the source.
     *
     * @param  array<int, string>  $found
     */
    protected function prune(array $found, bool $dryRun): int
    {
        $stale = Translation::where('group', '*')
            ->whereNotIn('key', $found)
            ->pluck('key')
            ->unique();

        if ($stale->isEmpty()) {
            return 0;
        }

        foreach ($stale as $key) {
            $this->line("  <fg=red>prune:</> {$this->preview($key)}");
        }

        $count = Translation::where('group', '*')->whereIn('key', $stale)->count();

        if (! $dryRun) {
            Translation::where('group', '*')->whereIn('key', $stale)->delete();
        }

        return $count;
    }

    protected function preview(string $key): string
    {
        return mb_strlen($key) > 60 ? mb_substr($key, 0, 60).'…' : $key;
    }
}
