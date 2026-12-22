<?php

namespace App\Concerns;

use App\Models\Setting;

/**
 * Adds a per-table "rows per page" selector to a Livewire list component.
 * Pair with Livewire\WithPagination. The selector defaults to the site-wide
 * Settings → General → Pagination value, with a few common step-ups alongside it.
 */
trait HasPerPage
{
    /** Sentinel page size meaning "show every row". */
    public const PER_PAGE_ALL = 100000;

    public int $perPage = 10;

    public function mountHasPerPage(): void
    {
        $this->perPage = Setting::perPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    /**
     * @return array<int, int>
     */
    public function perPageOptions(): array
    {
        $options = array_unique([Setting::perPage(), 25, 50, 100, 500]);
        sort($options);

        // "All" is a page size no table will ever reach (rendered as "All").
        return [...$options, self::PER_PAGE_ALL];
    }
}
