<?php

namespace App\Livewire\Admin;

use App\Support\Locale;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Livewire\Component;

class LocaleSwitcher extends Component
{
    public string $current = '';

    public function mount(): void
    {
        $this->current = Locale::current();
    }

    /**
     * Changes the panel's language for this user only. The site's language is set in
     * Settings, or by making a language the default in Languages.
     */
    public function switchTo(string $code): void
    {
        if ($code === $this->current || ! Locale::isSupported($code)) {
            return;
        }

        Cookie::queue(Cookie::forever(Locale::PANEL_COOKIE, $code));
        App::setLocale($code);

        $this->current = $code;

        // Full reload so every already-rendered label picks up the new locale.
        $this->redirect(request()->header('Referer') ?: route('admin.dashboard'));
    }

    public function render()
    {
        return view('livewire.admin.locale-switcher', [
            'languages' => Locale::active(),
        ]);
    }
}
