<?php

namespace App\Livewire\Admin\Portfolio;

use App\Concerns\HasTranslatableFields;
use App\Concerns\StaysOnForm;
use App\Models\PortfolioItem;
use App\Support\AdminActivity;
use App\Support\Slug;
use Livewire\Component;

/**
 * Create / edit form shared by Projects and Case Studies; the thin subclasses
 * below only say which kind they edit. Case studies also show challenge,
 * solution and result.
 */
abstract class Form extends Component
{
    use HasTranslatableFields;
    use StaysOnForm;

    public ?int $itemId = null;

    public array $title = [];

    public array $summary = [];

    public array $description = [];

    public array $challenge = [];

    public array $solution = [];

    public array $result = [];

    public string $slug = '';

    public string $autoSlug = '';

    public string $category = '';

    public string $client = '';

    public string $project_url = '';

    public string $completed_on = '';

    public string $featuredImage = '';

    public bool $is_featured = false;

    public int $sort_order = 0;

    abstract protected function type(): string;

    abstract protected function labels(): array;

    abstract protected function routes(): array;

    public function mount(?int $id = null): void
    {
        if (! $id) {
            return;
        }

        $item = PortfolioItem::where('type', $this->type())->findOrFail($id);
        $this->itemId = $id;
        $this->hydrateTranslatable($item, $this->translatableFields());
        $this->slug = (string) $item->slug;
        $this->category = (string) $item->category;
        $this->client = (string) $item->client;
        $this->project_url = (string) $item->project_url;
        $this->completed_on = $item->completed_on?->toDateString() ?? '';
        $this->featuredImage = (string) $item->featured_image;
        $this->is_featured = (bool) $item->is_featured;
        $this->sort_order = (int) $item->sort_order;
    }

    /** @return list<string> */
    protected function translatableFields(): array
    {
        return ['title', 'summary', 'description', 'challenge', 'solution', 'result'];
    }

    /** Live slug-as-you-type, only while the slug is empty or still the generated one. */
    public function updated(string $name, mixed $value): void
    {
        if (! $this->isPrimaryLocaleUpdate($name, 'title')) {
            return;
        }

        if ($this->slug === '' || $this->slug === $this->autoSlug) {
            $this->autoSlug = Slug::make((string) $value);
            $this->slug = $this->autoSlug;
        }
    }

    public function save(): void
    {
        if ($this->slug === '' && $this->primaryValue('title')) {
            $this->slug = Slug::make($this->primaryValue('title'));
        }

        $rules = $this->translatableRules([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'challenge' => 'nullable|string',
            'solution' => 'nullable|string',
            'result' => 'nullable|string',
        ]);
        $rules['slug'] = ['required', 'string', 'max:255', ...Slug::uniqueRules($this->itemId, PortfolioItem::class)];
        $rules['category'] = 'nullable|string|max:120';
        $rules['client'] = 'nullable|string|max:160';
        $rules['project_url'] = 'nullable|url|max:255';
        $rules['completed_on'] = 'nullable|date';
        $rules['sort_order'] = 'integer|min:0|max:65535';

        $this->validate($rules);

        $data = [
            'type' => $this->type(),
            'title' => $this->translatablePayload('title'),
            'summary' => $this->translatablePayload('summary') ?: null,
            'description' => $this->translatablePayload('description') ?: null,
            'slug' => $this->slug,
            'category' => $this->category ?: null,
            'client' => $this->client ?: null,
            'project_url' => $this->project_url ?: null,
            'completed_on' => $this->completed_on ?: null,
            'featured_image' => $this->featuredImage ?: null,
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
        ];

        if ($this->type() === PortfolioItem::TYPE_CASE_STUDY) {
            $data['challenge'] = $this->translatablePayload('challenge') ?: null;
            $data['solution'] = $this->translatablePayload('solution') ?: null;
            $data['result'] = $this->translatablePayload('result') ?: null;
        }

        $creating = $this->itemId === null;
        $one = $this->labels()['one'];

        if ($this->itemId) {
            PortfolioItem::where('type', $this->type())->findOrFail($this->itemId)->update($data);
        } else {
            // New records are live straight away; the list's status toggle switches them off.
            $data['status'] = 'active';
            $this->itemId = PortfolioItem::create($data)->id;
        }

        $this->dispatch('notify', message: "{$one} ".($creating ? 'created' : 'updated').' successfully');
        AdminActivity::log($creating ? 'created' : 'updated', "{$one}: {$this->primaryValue('title')}");

        $this->stayOnForm($creating, $this->routes()['edit'], $this->itemId);
    }

    public function render()
    {
        return view('livewire.admin.portfolio.form', [
            'labels' => $this->labels(),
            'routes' => $this->routes(),
            'isCaseStudy' => $this->type() === PortfolioItem::TYPE_CASE_STUDY,
        ])->layout('layouts.admin', ['title' => ($this->itemId ? 'Edit ' : 'New ').$this->labels()['one']]);
    }
}
