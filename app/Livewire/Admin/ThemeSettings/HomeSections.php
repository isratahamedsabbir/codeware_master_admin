<?php

namespace App\Livewire\Admin\ThemeSettings;

use App\Support\AdminActivity;
use App\Support\HomeSections as Sections;
use App\Support\Themes;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Theme Settings → Page Settings → Home: the theme's home page sections as a list
 * you drag into order and switch on or off. Each row is one partial the theme ships
 * (see App\Support\HomeSections); this component only decides their order.
 *
 * It saves the moment you drop or toggle — like the menu editor — rather than
 * waiting for the screen's Save bar, so it never has to share that form's state.
 */
class HomeSections extends Component
{
    public string $theme = '';

    public function mount(string $theme): void
    {
        $this->theme = $theme;
    }

    /** @param  list<string>  $keys  the section keys, top to bottom */
    public function reorder(array $keys): void
    {
        $this->guard();

        $disabled = collect(Sections::ordered($this->theme))->reject->enabled->pluck('key')->all();
        Sections::save($this->theme, array_map('strval', $keys), $disabled);
        $this->log('reordered');
    }

    public function toggle(string $key): void
    {
        $this->guard();

        $sections = collect(Sections::ordered($this->theme));

        if (! $sections->contains('key', $key)) {
            return;
        }

        Sections::save(
            $this->theme,
            $sections->pluck('key')->all(),
            $sections->filter(fn (array $s) => $s['key'] === $key ? $s['enabled'] : ! $s['enabled'])->pluck('key')->all(),
        );
        $this->log('toggled '.$key);
    }

    public function resetOrder(): void
    {
        $this->guard();

        Sections::reset($this->theme);
        $this->log('reset');
    }

    private function guard(): void
    {
        Gate::authorize('access-admin');
        abort_unless(Themes::isInstalled($this->theme), 404);
    }

    private function log(string $what): void
    {
        AdminActivity::log('theme.home_sections', 'Home sections of the '.$this->theme.' theme '.$what);
    }

    public function render()
    {
        return view('livewire.admin.theme-settings.home-sections', [
            'sections' => Sections::ordered($this->theme),
        ]);
    }
}
