<?php

namespace App\Livewire\Admin\Advance;

use Livewire\Component;

/**
 * Cleaning happens entirely in the browser (Alpine) — the pasted text never
 * leaves the page, so this component only supplies the layout.
 */
class TextCleaner extends Component
{
    public function render()
    {
        return view('livewire.admin.advance.text-cleaner')->layout('layouts.admin', ['title' => 'Text Cleaner']);
    }
}
