<?php

namespace App\Concerns;

use App\Support\AdminActivity;
use App\Support\PagesListing;
use Illuminate\Support\Facades\Gate;

/**
 * The "Show in Pages" modal of a module's list screen: Yes/No per Page type
 * for whether its companion pages appear on Admin → Pages. The component names
 * the types it owns through pagesListingTypes() — keys of PagesListing::TYPES.
 */
trait ManagesPagesListing
{
    /** @var array<string, string> '1' | '0' */
    public array $pagesListing = [];

    /** @return array<int, string> */
    abstract protected function pagesListingTypes(): array;

    public function mountManagesPagesListing(): void
    {
        foreach ($this->pagesListingTypes() as $type) {
            $this->pagesListing[$type] = PagesListing::shown($type) ? '1' : '0';
        }
    }

    public function savePagesListing(): void
    {
        Gate::authorize('access-admin-system');

        foreach ($this->pagesListingTypes() as $type) {
            PagesListing::set($type, ($this->pagesListing[$type] ?? '1') === '1' || $this->pagesListing[$type] === true);
        }

        AdminActivity::log('updated', 'Pages list visibility updated: '.implode(', ', $this->pagesListingTypes()));

        $this->dispatch('close-modal', name: 'pages-listing-settings');
        $this->dispatch('notify', message: 'Pages list setting saved.');
    }
}
