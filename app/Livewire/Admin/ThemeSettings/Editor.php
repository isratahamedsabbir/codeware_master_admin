<?php

namespace App\Livewire\Admin\ThemeSettings;

use App\Support\Themes;

/**
 * The page editor the storefront's on-site editor frames (App\Support\SiteEditor):
 * one page's settings group and nothing else — no sidebar, no header — with the same
 * state, uploads and save as Edit. Saving tells the parent window so it can reload
 * the page and show the change.
 */
class Editor extends Edit
{
    public function mount(?string $slug = null): void
    {
        parent::mount($slug);

        $page = (string) request()->query('page', '');

        if ($page !== '') {
            $this->selectGroup($page);
        }
    }

    public function save(): void
    {
        parent::save();

        if (! $this->getErrorBag()->any()) {
            $this->dispatch('site-editor-saved');
        }
    }

    public function render()
    {
        return view('livewire.admin.theme-settings.editor', $this->viewData())
            ->layout('layouts.embed', ['title' => Themes::manifest((string) $this->settingsFor)['name'].' · Edit page']);
    }
}
