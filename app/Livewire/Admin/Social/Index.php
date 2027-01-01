<?php

namespace App\Livewire\Admin\Social;

use App\Models\SocialLink;
use App\Support\AdminActivity;
use App\Support\SocialPlatforms;
use Illuminate\Support\Str;
use Livewire\Component;

class Index extends Component
{
    /** @var array<int, array{id: int|null, platform: string, label: string, url: string, key?: string}> */
    public array $links = [];

    public function mount(): void
    {
        $this->links = SocialLink::whereNotIn('platform', ['google_play', 'app_store'])
            ->orderBy('sort_order')->get()
            ->map(fn (SocialLink $link) => [
                'id' => $link->id,
                'platform' => $link->platform,
                'label' => $link->label,
                'url' => $link->url ?? '',
            ])
            ->all();
    }

    public function addLink(): void
    {
        // `key` keeps each new card its own while others are added or removed.
        $this->links[] = ['id' => null, 'key' => Str::random(8), 'platform' => '', 'label' => '', 'url' => ''];
    }

    /** A stored link is deleted at once (the button asks first); a new card just goes away. */
    public function removeLink(int $index): void
    {
        if (! isset($this->links[$index])) {
            return;
        }

        $link = $this->links[$index];

        if ($link['id'] !== null) {
            SocialLink::whereKey($link['id'])->delete();
            SocialLink::flushCache();

            AdminActivity::log('deleted', "Social link \"{$link['label']}\" removed");
            $this->dispatch('notify', message: __('Social link removed.'));
        }

        unset($this->links[$index]);
        $this->links = array_values($this->links);
        $this->resetErrorBag();
    }

    /** Saves one card; what is typed in the others stays as it is, unsaved. */
    public function saveLink(int $index): void
    {
        if (! isset($this->links[$index])) {
            return;
        }

        $this->resetErrorBag(["links.{$index}.platform", "links.{$index}.url"]);

        $link = $this->links[$index];
        $id = $link['id'] ?? null;
        $name = trim((string) ($link['platform'] ?? ''));
        $platform = $id !== null ? $name : SocialPlatforms::keyFor($name);
        $url = SocialPlatforms::clean($platform, (string) ($link['url'] ?? ''));

        if ($platform === '' || mb_strlen($name) > 50) {
            $this->addError("links.{$index}.platform", __('Enter the platform name, like Discord.'));
        } elseif ($id === null && SocialLink::where('platform', $platform)->exists()) {
            $this->addError("links.{$index}.platform", __('This platform is already in the list.'));
        }

        if ($url !== '' && (strlen($url) > 255 || SocialPlatforms::href($platform, $url) === null)) {
            $this->addError("links.{$index}.url", $platform === 'whatsapp'
                ? __('Enter the number with the country code, like +8801712345678.')
                : __('Enter the full link, like https://example.com/your-page.'));
        }

        if ($this->getErrorBag()->hasAny(["links.{$index}.platform", "links.{$index}.url"])) {
            return;
        }

        if ($id !== null) {
            // A query-builder update never fires Eloquent's `saved` event, so the
            // cache is dropped explicitly below.
            SocialLink::whereKey($id)->update(['url' => $url]);
        } else {
            $link['label'] = SocialPlatforms::ALL[$platform]['label'] ?? Str::ucfirst($name);
            $id = SocialLink::create([
                'platform' => $platform,
                'label' => $link['label'],
                'url' => $url,
                'sort_order' => (int) SocialLink::max('sort_order') + 1,
            ])->id;
        }

        SocialLink::flushCache();
        $this->links[$index] = ['id' => $id, 'platform' => $platform, 'label' => $link['label'], 'url' => $url];

        AdminActivity::log('updated', "Social link \"{$link['label']}\" updated");
        $this->dispatch('notify', message: __(':name saved.', ['name' => $link['label']]));
    }

    public function render()
    {
        return view('livewire.admin.social.index')->layout('layouts.admin', ['title' => 'Social Links']);
    }
}
