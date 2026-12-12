<?php

namespace App\Livewire\Admin\Advance;

use App\Models\MediaLibrary;
use App\Support\MediaLibraryUploader;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Editing runs entirely in the browser (canvas): crop, rotate, flip, resize and
 * colour adjustments never touch the server. The server only comes in when the
 * result is saved back to the Media Library as a new file — the original in the
 * gallery is never overwritten. "Download" is purely client side.
 */
class ImageEditor extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public $upload = null;

    /** Opened from the Media Library's "Edit Image" button: /advance/image-editor?media=ID */
    #[Url(as: 'media')]
    public ?int $media = null;

    public function saveToLibrary(string $name = ''): void
    {
        $this->authorize('create', MediaLibrary::class);

        $this->validate([
            'upload' => 'required|file|max:12288|mimes:jpg,jpeg,png,webp',
        ]);

        $path = $this->upload->store('media', 'public');

        $clean = trim(preg_replace('/[^\pL\pN _.\-]+/u', '', $name) ?? '');
        $original = ($clean !== '' ? $clean : 'edited-image').'.'.$this->upload->extension();

        $media = MediaLibraryUploader::store(
            $path,
            $original,
            $this->upload->getMimeType(),
            $this->upload->getSize(),
            auth()->id(),
        );

        $this->upload = null;

        $this->dispatch('notify', message: 'Image saved to the gallery');
        $this->dispatch('image-editor-saved', id: $media->id, url: $media->url);
    }

    public function render()
    {
        $item = $this->media ? MediaLibrary::find($this->media) : null;

        $initial = $item && $item->isImage()
            ? ['url' => $item->url, 'title' => $item->title ?: pathinfo((string) $item->original_filename, PATHINFO_FILENAME)]
            : null;

        return view('livewire.admin.advance.image-editor', ['initial' => $initial])->layout('layouts.admin', ['title' => 'Image Editor']);
    }
}
