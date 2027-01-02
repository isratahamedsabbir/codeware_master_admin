<?php

namespace App\Livewire\Admin\Products;

use App\Concerns\HasSeoFields;
use App\Concerns\HasTranslatableFields;
use App\Models\Discount;
use App\Models\MediaLibrary;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\ProductDealer;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\Type;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use App\Support\DigitalDownloads;
use App\Support\Locale;
use App\Support\PuckEditor;
use App\Support\Slug;
use App\Support\Stock;
use App\Support\Taxonomy;
use App\Support\Themes;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class Form extends Component
{
    use HasSeoFields, HasTranslatableFields, WithFileUploads;

    public ?int $productId = null;

    public ?int $pageId = null;

    public array $name = [];

    #[Validate('nullable|string|max:255')]
    public string $slug = '';

    /**
     * The last auto-generated slug value, so we know whether the admin has
     * manually diverged from it — see updated().
     */
    public string $autoSlug = '';

    #[Validate('nullable|string|max:100')]
    public string $sku = '';

    public string $barcode = '';

    #[Validate('nullable|string|max:40')]
    public string $label = '';

    /**
     * null = not yet checked, true = available (green), false = taken (red).
     */
    public ?bool $slugAvailable = null;

    /**
     * @var array<int, int>
     */
    public array $category_ids = [];

    /**
     * Shares the same tag pool as Blog Posts (App\Models\Tag) rather than a
     * product-specific list — see Tag::products().
     *
     * @var array<int, int>
     */
    #[Validate('nullable|array')]
    public array $tag_ids = [];

    /**
     * Products explicitly linked as "related" — a self-referential set chosen
     * from the product picker; the public API shows these (falling back to
     * same-category products when empty).
     *
     * @var array<int, int>
     */
    #[Validate('nullable|array')]
    public array $related_product_ids = [];

    #[Validate('nullable|string|max:255')]
    public string $newTagName = '';

    #[Validate('nullable|integer')]
    public string $brand_id = '';

    #[Validate('nullable|integer|exists:product_dealers,id')]
    public string $dealer_id = '';

    #[Validate('required|in:physical,digital')]
    public string $product_type = 'physical';

    #[Validate('required|in:new,used')]
    public string $product_condition = 'new';

    /** Digital products: newly picked files (PDF, Word, video) — stored privately. */
    public array $digital_uploads = [];

    /** Files already saved on the product: [id, name, kind, size]. */
    public array $digital_files = [];

    /** @var list<int> ids of saved files to delete on save */
    public array $remove_file_ids = [];

    #[Validate('required|numeric|min:0')]
    public string $price = '0';

    #[Validate('nullable|numeric|min:0|lt:price')]
    public string $discount_price = '';

    /**
     * The discount from the Discounts list applied to this product (pivot:
     * discount_product). Selecting one auto-computes discount_price from the
     * product price and pushes it into every variant — see updatedDiscountId().
     */
    #[Validate('nullable|integer|exists:discounts,id')]
    public string $discount_id = '';

    #[Validate('nullable|integer|min:0')]
    public string $quantity = '';

    /** Stock when the form opened, so that saving applies only what was changed here. */
    #[Locked]
    public array $loadedStock = [];

    #[Validate('nullable|numeric|min:0|max:99999999')]
    public string $cost_price = '';

    /** Blank = the site-wide figure (Products → Stock Settings). */
    #[Validate('nullable|integer|min:0|max:1000000')]
    public string $reorder_level = '';

    /** Whole months of warranty coverage from purchase; blank = no warranty. */
    #[Validate('nullable|integer|min:0|max:600')]
    public string $warranty_months = '';

    /** Landing-page template slug (themes/{slug}/views/landing/); blank = the default one. */
    public string $landing_page = '';

    public bool $is_featured = false;

    public array $description = [];

    /** Short summary for the product — rich text via the Details section. */
    public array $excerpt = [];

    /** Free-form specification list/table — rich text via the Details section. */
    public array $specifications = [];

    public string $featured_image = '';

    public string $featuredImagePickerId = '';

    /**
     * Ordered Media Library ids for the product's gallery — order in this array
     * is the display order, persisted to product_media.sort_order on save (see
     * persistProduct()). Kept as plain ids rather than binding the picker to
     * hydrated MediaLibrary models directly so re-ordering is a cheap array
     * operation instead of re-fetching.
     */
    public array $gallery_ids = [];

    public string $galleryPickerId = '';

    /**
     * Flat list of variant combinations (e.g. "Color: Red, Size: Small"), each
     * optionally overriding the product's price/stock. Built via
     * generateVariations(), which takes the checked values in
     * $variationSelectedValues and produces the cartesian product across every
     * attribute that has at least one value checked — combinations that
     * already existed keep their price/discount/quantity/visible, only new
     * ones start blank and visible. 'visible' controls whether the combination
     * is exposed on the public API/storefront — a generated combination that
     * doesn't actually exist (e.g. no Red XXL in stock) can be hidden instead
     * of deleted, and regenerated back into existence later without losing
     * its price. Shape: [['attributes' => ['Color' => 'Red', 'Size' =>
     * 'Small'], 'sku' => 'TSHIRT-RED-S', 'price' => '500.00',
     * 'discount_price' => null, 'quantity' => '10', 'visible' => true,
     * 'image' => null, 'note' => null], ...]. Every combination carries its
     * own sku, auto-derived from the base product sku + the attribute values
     * (see autoVariantSku()) and shown read-only in the card's footer.
     *
     * @var array<int, array{attributes: array<string, string>, sku: string, price: string, discount_price: string, quantity: string, visible: bool, image: ?string, note: ?string}>
     */
    public array $variations = [];

    /**
     * Which of the system's attributes (e.g. Color, Size, Material) are
     * relevant for this product — controls which value pickers show below,
     * so a product doesn't get cluttered with every attribute ever defined.
     *
     * @var array<int, string>
     */
    public array $variationActiveAttributes = [];

    /**
     * Backing state for the value checkboxes above the variation cards, keyed
     * by attribute name (e.g. ['Color' => ['Red', 'Blue'], 'Size' =>
     * ['Small']]). generateVariations() reads this to build the combinations.
     *
     * @var array<string, array<int, string>>
     */
    public array $variationSelectedValues = [];

    /**
     * Backed by the shared `faqs` table (App\Concerns\HasFaqs), not a column
     * on the product itself — see persistProduct(), which replaces the whole
     * list via Product::syncFaqs() on every save. Not translatable — `is_active`
     * controls whether a question shows on the storefront.
     *
     * @var array<int, array{question: string, answer: string, is_active: bool}>
     */
    public array $faqs = [];

    public function mount(?int $id = null): void
    {
        $this->featuredImagePickerId = 'featured-image-'.Str::uuid()->toString();
        $this->galleryPickerId = 'product-gallery-'.Str::uuid()->toString();

        if ($id) {
            $product = Product::findOrFail($id);
            $this->productId = $id;
            $this->hydrateTranslatable($product, ['name', 'description', 'excerpt', 'specifications']);
            $this->slug = $product->slug ?? '';
            $this->category_ids = $product->categories->pluck('id')->all();
            $this->tag_ids = $product->tags->pluck('id')->all();
            $this->related_product_ids = $product->relatedProducts()
                ->pluck('product_related_product.related_product_id')
                ->all();
            $this->brand_id = $product->brand_id !== null ? (string) $product->brand_id : '';
            $this->dealer_id = $product->dealer_id !== null ? (string) $product->dealer_id : '';
            $this->sku = $product->sku ?? '';
            $this->barcode = $product->barcode ?? '';
            $this->label = $product->label ?? '';
            $this->product_type = $product->product_type;
            $this->product_condition = $product->product_condition ?? 'new';
            $this->digital_files = $product->files->map(fn ($f) => [
                'id' => $f->id, 'name' => $f->name, 'kind' => $f->kind(), 'size' => $f->sizeLabel(),
            ])->all();
            $this->price = (string) $product->price;
            $this->discount_price = $product->discount_price !== null ? (string) $product->discount_price : '';
            $this->discount_id = $product->discounts->first()?->id !== null ? (string) $product->discounts->first()->id : '';

            if ($this->discount_id === '') {
                $this->discount_price = '';
            }
            $this->quantity = $product->quantity !== null ? (string) $product->quantity : '';
            $this->loadedStock = Stock::levels($product);
            $this->cost_price = AdminAccess::seesCosts() ? $this->plainNumber($product->cost_price) : '';
            $this->reorder_level = (string) $product->reorder_level;
            $this->warranty_months = $product->warranty_months !== null ? (string) $product->warranty_months : '';
            $this->landing_page = (string) $product->landing_page;
            $this->is_featured = (bool) $product->is_featured;

            $this->featured_image = $product->featured_image ?? '';
            $this->gallery_ids = $product->gallery->pluck('id')->all();
            $this->variations = collect($product->variations ?? [])->map(fn ($row) => [
                // Older rows saved before combinations were supported only had
                // a single 'attribute'/'value' pair — fold them into the same
                // shape so existing data keeps working under the new picker.
                'attributes' => $row['attributes'] ?? (filled($row['attribute'] ?? null) ? [$row['attribute'] => $row['value']] : []),
                'sku' => $row['sku'] ?? '',
                'price' => $row['price'] ?? '',
                'discount_price' => $row['discount_price'] ?? '',
                'quantity' => $row['quantity'] ?? '',
                'visible' => $row['visible'] ?? true,
                'image' => $row['image'] ?? '',
                'note' => $row['note'] ?? '',
            ])->map(function (array $row) use ($product) {
                $own = $product->variation_inventory[Stock::key($row['attributes'])] ?? [];

                return $row + [
                    'cost_price' => AdminAccess::seesCosts() ? $this->plainNumber($own['cost_price'] ?? null) : '',
                    'reorder_level' => (string) ($own['reorder_level'] ?? ''),
                ];
            })->all();

            foreach ($this->variations as $row) {
                foreach ($row['attributes'] as $attributeName => $value) {
                    if (! in_array($attributeName, $this->variationActiveAttributes, true)) {
                        $this->variationActiveAttributes[] = $attributeName;
                    }

                    if (! in_array($value, $this->variationSelectedValues[$attributeName] ?? [], true)) {
                        $this->variationSelectedValues[$attributeName][] = $value;
                    }
                }
            }

            $this->faqs = $product->faqs->map(fn ($faq) => [
                'question' => $faq->question,
                'answer' => $faq->answer ?? '',
                'is_active' => (bool) $faq->is_active,
            ])->all();

            $this->pageId = $product->page?->id;
            $this->hydrateSeoFieldsFromPage($product->page);

            $this->checkSlugAvailability();
        }
    }

    #[Computed]
    public function galleryMedia()
    {
        $media = MediaLibrary::whereIn('id', $this->gallery_ids)->get()->keyBy('id');

        return collect($this->gallery_ids)->map(fn ($id) => $media->get($id))->filter()->values();
    }

    public function addGalleryImage(int $id): void
    {
        if (! in_array($id, $this->gallery_ids, true) && MediaLibrary::whereKey($id)->exists()) {
            $this->gallery_ids[] = $id;
        }
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function addGalleryImages(array $ids): void
    {
        $validIds = MediaLibrary::whereIn('id', $ids)->pluck('id')->all();

        // Preserve the order the picker returned them in (the order they were
        // clicked/selected), not whatever whereIn() happened to fetch them in.
        foreach ($ids as $id) {
            if (in_array($id, $validIds, true) && ! in_array($id, $this->gallery_ids, true)) {
                $this->gallery_ids[] = $id;
            }
        }
    }

    public function removeGalleryImage(int $id): void
    {
        $this->gallery_ids = array_values(array_diff($this->gallery_ids, [$id]));
    }

    /**
     * @param  array<int, int>  $order  Media ids in their new display order.
     */
    public function reorderGallery(array $order): void
    {
        $this->gallery_ids = array_values(array_intersect($order, $this->gallery_ids));
    }

    /**
     * Builds every combination across the attributes that currently have at
     * least one checked value (e.g. Color: Red, Blue + Size: Small produces
     * Red/Small, Red/Large is skipped since Large isn't checked, Blue/Small).
     * Attribute order follows productAttributes() so the combination order
     * stays stable across regenerations. A combination that already exists
     * keeps its price/discount/quantity; combinations no longer matching the
     * checked values are dropped.
     */
    public function generateVariations(): void
    {
        $axes = [];

        foreach ($this->productAttributes as $attribute) {
            if (! in_array($attribute->name, $this->variationActiveAttributes, true)) {
                continue;
            }

            $values = array_values(array_filter($this->variationSelectedValues[$attribute->name] ?? []));

            if ($values !== []) {
                $axes[$attribute->name] = $values;
            }
        }

        if ($axes === []) {
            return;
        }

        $combinations = [[]];

        foreach ($axes as $attributeName => $values) {
            $next = [];

            foreach ($combinations as $combo) {
                foreach ($values as $value) {
                    $next[] = $combo + [$attributeName => $value];
                }
            }

            $combinations = $next;
        }

        $existing = collect($this->variations)->keyBy(
            fn ($row) => $this->variationComboKey($row['attributes'] ?? [])
        );

        $this->variations = collect($combinations)
            ->map(fn ($attributes) => $existing->get($this->variationComboKey($attributes)) ?? [
                'attributes' => $attributes,
                'sku' => $this->autoVariantSku($attributes),
                'price' => $this->price,
                'discount_price' => $this->discount_price,
                'quantity' => '',
                'visible' => true,
                'image' => '',
                'note' => '',
                'cost_price' => '',
                'reorder_level' => '',
            ])
            ->values()
            ->all();
    }

    /**
     * Derives a combination's sku from the base product sku + its attribute
     * values, e.g. base "TSHIRT" with Color: Red, Size: Small →
     * "TSHIRT-RED-SMALL". Values are uppercased, stripped to safe characters,
     * and joined in attribute order. Returns '' when the product has no base
     * sku yet, so a combination added before the sku is set stays blank (and
     * gets filled the same way at save time).
     *
     * @param  array<string, string>  $attributes
     */
    public function autoVariantSku(array $attributes): string
    {
        if ($this->sku === '') {
            return '';
        }

        $suffix = collect($attributes)
            ->map(fn (string $value) => Str::upper(preg_replace('/[^A-Za-z0-9]+/', '', Str::ascii($value)) ?: 'X'))
            ->implode('-');

        return $suffix === '' ? $this->sku : "{$this->sku}-{$suffix}";
    }

    /**
     * A stable identity for a combination regardless of the order its
     * attributes happen to be in, used to match old rows against newly
     * generated ones so their price/discount/quantity survive a regenerate.
     */
    private function variationComboKey(array $attributes): string
    {
        ksort($attributes);

        return json_encode($attributes);
    }

    /**
     * When the product uses variants, the overall Quantity is the sum of every
     * variant's quantity (a variant stock IS the product stock). Runs live on
     * any variation change and again at the top of save()/saveAndOpenPageBuilder()
     * so validation always sees the merged total. A blank variant Qty counts
     * as 0 (out of stock), so with variants present the field always reflects
     * the variant total.
     */
    private function syncQuantityFromVariations(): void
    {
        if ($this->variations === []) {
            return;
        }

        $total = collect($this->variations)->reduce(
            fn ($carry, $row) => $carry + (int) ($row['quantity'] ?? 0),
            0
        );

        $this->quantity = (string) $total;
    }

    public function removeVariation(int $index): void
    {
        unset($this->variations[$index]);
        $this->variations = array_values($this->variations);
    }

    public function addFaq(): void
    {
        $this->faqs[] = ['question' => '', 'answer' => '', 'is_active' => true];
    }

    public function removeFaq(int $index): void
    {
        unset($this->faqs[$index]);
        $this->faqs = array_values($this->faqs);
    }

    /**
     * Drops any row left with no question — e.g. a blank card added via
     * addFaq() and never filled in.
     *
     * @return array<int, array{question: string, answer: string, is_active: bool}>
     */
    private function cleanedFaqs(): array
    {
        return collect($this->faqs)
            ->filter(fn ($row) => filled($row['question'] ?? null))
            ->map(fn ($row) => [
                'question' => $row['question'],
                'answer' => $row['answer'] ?? '',
                'is_active' => (bool) ($row['is_active'] ?? true),
            ])
            ->values()
            ->all();
    }

    /**
     * Drops any row left with no attributes — shouldn't normally happen since
     * generateVariations() already guards against it, but keeps save() safe
     * regardless. A blank row sku is auto-filled from the base sku, same as
     * generateVariations() does for brand-new combinations.
     *
     * @return array<int, array{attributes: array<string, string>, sku: ?string, price: ?string, discount_price: ?string, quantity: ?string, visible: bool, image: ?string, note: ?string}>
     */
    private function cleanedVariations(): array
    {
        return collect($this->variations)
            ->filter(fn ($row) => filled($row['attributes'] ?? null))
            ->map(fn ($row) => [
                'attributes' => $row['attributes'],
                'sku' => filled($row['sku'] ?? null) ? $row['sku'] : $this->autoVariantSku($row['attributes']),
                'price' => filled($row['price'] ?? null) ? $row['price'] : null,
                'discount_price' => filled($row['discount_price'] ?? null) ? $row['discount_price'] : null,
                'quantity' => filled($row['quantity'] ?? null) ? $row['quantity'] : 0,
                'visible' => (bool) ($row['visible'] ?? true),
                'image' => filled($row['image'] ?? null) ? $row['image'] : null,
                'note' => filled($row['note'] ?? null) ? $row['note'] : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Live slug-as-you-type — regenerates from the primary locale's name only
     * while the slug still matches what we last auto-generated (i.e. the
     * admin hasn't typed a custom one), or is empty. Editing an existing
     * product's name never touches its already-set slug this way, since
     * autoSlug starts empty and never matches a loaded slug. Livewire's magic
     * updated{Field}() hooks don't fire for array sub-key mutations like
     * "name.en", so this lives in the generic updated() catch-all instead.
     */
    public function updated(string $name, mixed $value): void
    {
        if ($name === 'variationActiveAttributes' || str_starts_with($name, 'variationSelectedValues.')) {
            $this->generateVariations();

            return;
        }

        if (str_starts_with($name, 'variations.')) {
            $this->syncQuantityFromVariations();

            return;
        }

        if (! $this->isPrimaryLocaleUpdate($name, 'name')) {
            return;
        }

        if ($this->slug === '' || $this->slug === $this->autoSlug) {
            $this->autoSlug = Slug::make($value);
            $this->slug = $this->autoSlug;
        }

        $this->syncCanonicalSlug();
        $this->checkSlugAvailability();
    }

    /**
     * When the product-level discount price is set (or cleared), push it into
     * every variant's discount_price so the sale price applies across the board
     * automatically. Each variant can still be overridden individually
     * afterwards — only a change to the base discount re-applies it.
     */
    public function updatedDiscountPrice(): void
    {
        $this->pushDiscountPriceToVariants();
    }

    /**
     * A discount picked from the Discounts list: apply its sale price to the
     * product (discount_price) and onward into every variant. Clearing the
     * selection removes the applied discount prices too, putting the product
     * back at its regular price.
     */
    public function updatedDiscountId(): void
    {
        if ($this->discount_id === '') {
            $this->discount_price = '';
        } else {
            $this->applySelectedDiscountToPrice();
        }

        $this->pushDiscountPriceToVariants();
    }

    /**
     * While a discount is applied, a change to the regular price re-derives
     * the sale price (e.g. 10% off a new price) instead of leaving the old
     * computed value behind.
     */
    public function updatedPrice(): void
    {
        if ($this->discount_id === '') {
            return;
        }

        $this->applySelectedDiscountToPrice();
        $this->pushDiscountPriceToVariants();
    }

    /**
     * Recomputes discount_price from the selected discount and the current
     * price. Skipped for a non-numeric/zero price so a still-empty price never
     * locks in a bogus 0.00 sale price that fails validation.
     */
    private function applySelectedDiscountToPrice(): void
    {
        if (! is_numeric($this->price) || (float) $this->price <= 0) {
            return;
        }

        $discount = Discount::find((int) $this->discount_id);

        if ($discount) {
            $this->discount_price = number_format($discount->priceFor((float) $this->price), 2, '.', '');
        }
    }

    /**
     * Pushes the current product-level discount_price into every variant so a
     * discount applied at product level automatically covers the whole
     * combination set ("discount added to the product lands on the variants").
     */
    private function pushDiscountPriceToVariants(): void
    {
        foreach ($this->variations as $i => $row) {
            $this->variations[$i]['discount_price'] = $this->discount_price;
        }
    }

    /**
     * Fires on direct manual edits to the slug field too, so the red/green
     * indicator stays accurate whether the slug came from auto-typing or a
     * deliberate override.
     */
    public function updatedSlug(): void
    {
        $this->slug = Slug::lower($this->slug);
        $this->syncCanonicalSlug();
        $this->checkSlugAvailability();
    }

    private function checkSlugAvailability(): void
    {
        $this->slugAvailable = Slug::isAvailable($this->slug, $this->pageId);
    }

    #[Computed]
    public function productCategories()
    {
        return ProductCategory::orderBy('sort_order')->get();
    }

    /**
     * Every category, depth-first flattened for the Categories checkbox
     * picker — subcategories render indented directly under their parent.
     */
    #[Computed]
    public function categoryTree()
    {
        return ProductCategory::tree($this->productCategories);
    }

    /**
     * Same flattened tree, but as plain arrays for the Alpine expandable
     * picker — each row carries its id, name, parent, depth and child stats so
     * the client can render +/− toggles and show/hide children without a
     * second round trip.
     */
    #[Computed]
    public function categoryPickerTree()
    {
        return $this->categoryTree
            ->map(fn ($cat) => [
                'id' => $cat->id,
                'name' => $cat->getTranslation('name', Locale::primary(), false),
                'parent_id' => $cat->parent_id,
                'depth' => $cat->depth,
                'has_children' => $this->categoryTree->contains(fn ($c) => $c->parent_id === $cat->id),
                'child_count' => $this->categoryTree->where('parent_id', $cat->id)->count(),
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function tags()
    {
        return Tag::whereIn('type_id', Type::subquery(Type::PRODUCT))->orderBy('id')->get();
    }

    /**
     * Candidate products for the Related Products picker — every product
     * except the one being edited (a product can't be related to itself).
     * Bound client-side; the search filtering happens in the Alpine widget.
     */
    #[Computed]
    public function relatedProductOptions()
    {
        return Product::query()
            ->when($this->productId, fn ($q) => $q->where('id', '!=', $this->productId))
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->getTranslation('name', Locale::primary(), false),
            ])
            ->all();
    }

    /**
     * Creates a tag right from the form (type = product) and selects it — the
     * admin doesn't need to leave the product to build up its tag list.
     */
    public function createTag(): void
    {
        $this->validate(['newTagName' => 'required|string|max:255']);

        $name = trim($this->newTagName);

        if ($name === '') {
            return;
        }

        $this->newTagName = '';

        // Reuse by name within the product pool only. Name is unique per locale
        // per kind, but the pool is part of what a tag is, so a product tag
        // can't adopt a post tag that happens to share the string — that would
        // silently move the tag onto this product.
        $tag = Tag::where('name->'.Locale::primary(), $name)
            ->whereIn('type_id', Type::subquery(Type::PRODUCT))
            ->first();

        if (! $tag) {
            $tag = Tag::create([
                'name' => [Locale::primary() => $name],
                'type_id' => Type::idFor(Type::PRODUCT),
                'status' => 'active',
            ]);
            $this->dispatch('notify', message: 'Tag created successfully');
        }

        if (! in_array($tag->id, $this->tag_ids, true)) {
            $this->tag_ids[] = $tag->id;
        }
    }

    #[Computed]
    public function productAttributes()
    {
        return ProductAttribute::orderBy('name')->get();
    }

    #[Computed]
    public function productBrands()
    {
        return ProductBrand::whereIn('type_id', Type::subquery(Type::PRODUCT))->orderBy('sort_order')->orderBy('name->en')->get();
    }

    #[Computed]
    public function productDealers()
    {
        return ProductDealer::orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * Whether the Dealer card is shown at all. It follows the 'dealer' role's
     * status: with the role deactivated there is no Dealer Portal and nobody who
     * can hold it, so the picker would only ever be a dead end. dealer_id itself
     * is left untouched on save, so a product that already had one keeps it and
     * it reappears the moment the role is switched back on.
     */
    #[Computed]
    public function dealerRoleActive(): bool
    {
        return User::isRoleActive('dealer');
    }

    /**
     * Active discounts only, for the product-level dropdown — inactive
     * ones are hidden so they can't be newly attached from here. The
     * product's current discount is kept even if it went inactive, so an
     * existing attachment never silently disappears from the select.
     */
    /** Landing pages the active theme ships, for the picker. */
    #[Computed]
    public function landingOptions(): array
    {
        return Themes::landingPages();
    }

    #[Computed]
    public function discountOptions()
    {
        $active = Discount::active()->orderBy('name')->get();

        if ($this->discount_id !== '' && ! $active->contains('id', (int) $this->discount_id)) {
            $current = Discount::find((int) $this->discount_id);
            if ($current) {
                $active->push($current);
                $active = $active->sortBy('name')->values();
            }
        }

        return $active;
    }

    public function openPuckEditor(): void
    {
        if (! $this->pageId) {
            return;
        }

        $token = PuckEditor::token(auth()->user(), "puck-builder-{$this->pageId}");

        $url = config('cms.editor_base_url')."/puck/edit/product/{$this->pageId}#token={$token}";
        $this->js('window.open('.json_encode($url).', \'_blank\')');
    }

    /**
     * Per-combination sku validation: each auto-generated sku must be unique
     * across the product's own combinations and never equal to the base
     * product sku. Global uniqueness can't be DB-enforced (the skus live
     * inside a JSON array), so uniqueness is scoped to the product — the same
     * convention cart/order resolution uses to tell combinations apart.
     *
     * @return array<int, string|\Closure>
     */
    private function variationSkuRules(): array
    {
        return [
            'nullable', 'string',
            function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || $value === '') {
                    return;
                }

                if ($value === $this->sku) {
                    $fail('The variant SKU must be different from the product SKU.');

                    return;
                }

                $index = (int) Str::after(Str::before($attribute, '.sku'), 'variations.');

                foreach ($this->variations as $i => $row) {
                    if ($i === $index) {
                        continue;
                    }

                    if (($row['sku'] ?? '') === $value) {
                        $fail("The variant SKU {$value} is already used on another variant.");

                        return;
                    }
                }
            },
        ];
    }

    public function saveAndOpenPageBuilder(): void
    {
        $this->syncQuantityFromVariations();

        if (empty($this->slug) && $this->primaryValue('name')) {
            $this->slug = Slug::make($this->primaryValue('name'));
        }

        $rules = array_merge($this->getRules(), $this->translatableRules([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'excerpt' => 'nullable|string',
            'specifications' => 'nullable|string',
        ]), $this->translatableRules(self::seoTranslatableFields()));
        $rules['slug'] = [
            'required', 'string', 'max:255',
            ...Slug::uniqueRules($this->pageId),
        ];
        $rules['sku'] = [
            'nullable', 'string', 'max:100',
            $this->productId ? 'unique:products,sku,'.$this->productId : 'unique:products,sku',
        ];
        $rules['barcode'] = [
            'nullable', 'string', 'max:64',
            $this->productId ? 'unique:products,barcode,'.$this->productId : 'unique:products,barcode',
        ];
        $rules['variations.*.price'] = 'nullable|numeric|min:0';
        $rules['variations.*.discount_price'] = 'nullable|numeric|min:0|lt:variations.*.price';
        $rules['variations.*.quantity'] = 'nullable|integer|min:0|lte:quantity';
        $rules['variations.*.cost_price'] = 'nullable|numeric|min:0|max:99999999';
        $rules['variations.*.reorder_level'] = 'nullable|integer|min:0|max:1000000';
        $rules['variations.*.image'] = 'nullable|string|max:500';
        $rules['variations.*.note'] = 'nullable|string|max:2000';
        $rules['variations.*.sku'] = $this->variationSkuRules();
        $rules['faqs.*.question'] = 'nullable|string|max:255';
        $rules['brand_id'] = Taxonomy::nullableRule(ProductBrand::class);
        $rules['category_ids'] = 'array';
        $rules['category_ids.*'] = Taxonomy::eachRule(ProductCategory::class);
        $rules['tag_ids.*'] = Taxonomy::eachRule(Tag::class, Type::PRODUCT);
        $rules['related_product_ids.*'] = ['integer', Rule::exists('products', 'id')];
        $rules['landing_page'] = ['nullable', Rule::in(array_keys(Themes::landingPages()))];
        $rules['digital_uploads.*'] = ['file', 'mimes:'.implode(',', DigitalDownloads::EXTENSIONS), 'max:'.DigitalDownloads::MAX_KB];

        $this->validate($rules);

        $this->persistProduct();

        $token = PuckEditor::token(auth()->user(), "puck-builder-{$this->pageId}");

        $url = config('cms.editor_base_url')."/puck/edit/product/{$this->pageId}#token={$token}";
        $this->js('window.open('.json_encode($url).', \'_blank\')');

        $this->redirect(route('admin.products.edit', $this->productId), navigate: true);
    }

    public function save(): void
    {
        $this->syncQuantityFromVariations();

        if (empty($this->slug) && $this->primaryValue('name')) {
            $this->slug = Slug::make($this->primaryValue('name'));
        }

        $rules = array_merge($this->getRules(), $this->translatableRules([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'excerpt' => 'nullable|string',
            'specifications' => 'nullable|string',
        ]), $this->translatableRules(self::seoTranslatableFields()));
        $rules['slug'] = [
            'required', 'string', 'max:255',
            ...Slug::uniqueRules($this->pageId),
        ];
        $rules['sku'] = [
            'nullable', 'string', 'max:100',
            $this->productId ? 'unique:products,sku,'.$this->productId : 'unique:products,sku',
        ];
        $rules['barcode'] = [
            'nullable', 'string', 'max:64',
            $this->productId ? 'unique:products,barcode,'.$this->productId : 'unique:products,barcode',
        ];
        $rules['variations.*.price'] = 'nullable|numeric|min:0';
        $rules['variations.*.discount_price'] = 'nullable|numeric|min:0|lt:variations.*.price';
        $rules['variations.*.quantity'] = 'nullable|integer|min:0|lte:quantity';
        $rules['variations.*.cost_price'] = 'nullable|numeric|min:0|max:99999999';
        $rules['variations.*.reorder_level'] = 'nullable|integer|min:0|max:1000000';
        $rules['variations.*.image'] = 'nullable|string|max:500';
        $rules['variations.*.note'] = 'nullable|string|max:2000';
        $rules['variations.*.sku'] = $this->variationSkuRules();
        $rules['faqs.*.question'] = 'nullable|string|max:255';
        $rules['brand_id'] = Taxonomy::nullableRule(ProductBrand::class);
        $rules['category_ids'] = 'array';
        $rules['category_ids.*'] = Taxonomy::eachRule(ProductCategory::class);
        $rules['tag_ids.*'] = Taxonomy::eachRule(Tag::class, Type::PRODUCT);
        $rules['related_product_ids.*'] = ['integer', Rule::exists('products', 'id')];
        $rules['landing_page'] = ['nullable', Rule::in(array_keys(Themes::landingPages()))];
        $rules['digital_uploads.*'] = ['file', 'mimes:'.implode(',', DigitalDownloads::EXTENSIONS), 'max:'.DigitalDownloads::MAX_KB];

        $this->validate($rules);

        $creating = $this->productId === null;

        $this->persistProduct();

        $this->dispatch('notify', message: $creating ? 'Product created successfully' : 'Product updated successfully');

        // Saving keeps the admin on the form: a new product lands on its own edit
        // page, an existing one simply stays where it is.
        if ($creating) {
            $this->redirect(route('admin.products.edit', $this->productId), navigate: true);
        }
    }

    /** 12.5000 → 12.5 */
    private function plainNumber(mixed $value): string
    {
        return $value === null || $value === '' ? '' : (string) (float) $value;
    }

    /**
     * Cost and reorder level of the options that have their own. Kept apart from
     * `variations`, which the storefront and the public API print.
     *
     * @return array<string, array{cost_price?: float, reorder_level?: int}>|null
     */
    private function variationInventory(): ?array
    {
        $own = [];
        $seesCosts = AdminAccess::seesCosts();
        $stored = $seesCosts || ! $this->productId ? [] : (Product::find($this->productId)?->variation_inventory ?? []);

        foreach ($this->variations as $row) {
            // Somebody who cannot see costs must not wipe (or set) them by saving.
            $cost = $seesCosts ? ($row['cost_price'] ?? null) : ($stored[Stock::key($row['attributes'] ?? [])]['cost_price'] ?? null);

            $values = array_filter([
                'cost_price' => filled($cost) ? (float) $cost : null,
                'reorder_level' => filled($row['reorder_level'] ?? null) ? (int) $row['reorder_level'] : null,
            ], fn ($value) => $value !== null);

            if ($values !== [] && filled($row['attributes'] ?? null)) {
                $own[Stock::key($row['attributes'])] = $values;
            }
        }

        return $own ?: null;
    }

    /** The form stays open after saving: it now shows, and starts from, the real stock. */
    private function showSavedStock(Product $product): void
    {
        $this->loadedStock = Stock::levels($product);
        $this->quantity = (string) $product->quantity;

        foreach ($this->variations as $i => $row) {
            $this->variations[$i]['quantity'] = $this->loadedStock[Stock::key($row['attributes'] ?? [])] ?? 0;
        }
    }

    private function persistProduct(): void
    {
        $creating = $this->productId === null;

        $data = [
            'name' => $this->translatablePayload('name'),
            'brand_id' => $this->brand_id !== '' ? (int) $this->brand_id : null,
            'dealer_id' => $this->dealer_id !== '' ? (int) $this->dealer_id : null,
            'sku' => $this->sku !== '' ? $this->sku : null,
            'barcode' => trim($this->barcode) !== '' ? trim($this->barcode) : null,
            'label' => trim($this->label) !== '' ? trim($this->label) : null,
            'product_type' => $this->product_type,
            'product_condition' => $this->product_condition,
            'price' => $this->price,
            'discount_price' => $this->discount_price !== '' && $this->discount_id !== '' ? $this->discount_price : null,
            'quantity' => $this->quantity !== '' ? $this->quantity : 0,
            'cost_price' => $this->cost_price !== '' ? $this->cost_price : null,
            'reorder_level' => $this->reorder_level !== '' ? $this->reorder_level : null,
            'variation_inventory' => $this->variationInventory(),
            'warranty_months' => $this->warranty_months !== '' ? $this->warranty_months : null,
            'landing_page' => $this->landing_page !== '' ? $this->landing_page : null,
            'is_featured' => $this->is_featured,
            'description' => $this->translatablePayload('description') ?: null,
            'excerpt' => $this->translatablePayload('excerpt') ?: null,
            'specifications' => $this->translatablePayload('specifications') ?: null,
            'featured_image' => $this->featured_image ?: null,
            'variations' => $this->cleanedVariations(),
        ];

        if (! AdminAccess::seesCosts()) {
            unset($data['cost_price']);
        }

        // Stock has a permission of its own; the rest of the form saves without it.
        if (! AdminAccess::changesStock()) {
            $data['quantity'] = $this->loadedStock[Stock::BASE] ?? array_sum($this->loadedStock);
            $data['variations'] = array_map(
                fn (array $row) => ['quantity' => $this->loadedStock[Stock::key($row['attributes'])] ?? 0] + $row,
                $data['variations'] ?? [],
            ) ?: $data['variations'];
        }

        if ($this->productId) {
            $product = Stock::saveProduct(Product::findOrFail($this->productId), $data, $this->loadedStock);
        } else {
            // New records are live straight away; the list's status toggle switches them off.
            $data['status'] = 'active';
            $product = Stock::saveProduct(null, $data, []);
            $this->productId = $product->id;
        }

        $this->showSavedStock($product);

        $this->persistDigitalFile($product);

        $product->gallery()->sync(
            collect($this->gallery_ids)->mapWithKeys(fn ($id, $index) => [$id => ['sort_order' => $index]])->all()
        );

        $product->categories()->sync($this->category_ids);

        $product->tags()->sync($this->tag_ids);

        $product->relatedProducts()->sync(
            collect($this->related_product_ids)
                ->filter(fn ($id) => (int) $id !== $product->id)
                ->mapWithKeys(fn ($id, $index) => [(int) $id => ['sort_order' => $index]])->all()
        );

        $product->discounts()->sync($this->discount_id !== '' ? [(int) $this->discount_id] : []);

        $product->syncFaqs($this->cleanedFaqs());

        $page = Page::updateOrCreate(
            ['type' => 'product', 'product_id' => $product->id],
            [
                'user_id' => auth()->id(),
                'title' => $this->translatablePayload('name'),
                'slug' => $this->slug,
                'status' => $product->status,
                ...$this->seoPagePayload(),
            ]
        );
        $this->pageId = $page->id;

        AdminActivity::log(
            $creating ? 'created' : 'updated',
            "Product #{$product->id}: {$this->primaryValue('name')}",
        );
    }

    /** Drops a picked-but-not-yet-saved file from the list. */
    public function removeUpload(int $index): void
    {
        unset($this->digital_uploads[$index]);
        $this->digital_uploads = array_values($this->digital_uploads);
    }

    public function removeFile(int $id): void
    {
        $this->remove_file_ids[] = $id;
    }

    public function keepFile(int $id): void
    {
        $this->remove_file_ids = array_values(array_diff($this->remove_file_ids, [$id]));
    }

    /**
     * Saves newly picked files and deletes the ones marked for removal. A
     * physical product never keeps files — switching the type back drops them.
     */
    private function persistDigitalFile(Product $product): void
    {
        $digital = $this->product_type === 'digital';

        $product->files()
            ->when($digital, fn ($q) => $q->whereIn('id', $this->remove_file_ids))
            ->get()
            ->each->delete();

        if ($digital) {
            $next = (int) $product->files()->max('sort_order') + 1;

            foreach ($this->digital_uploads as $upload) {
                $name = $upload->getClientOriginalName();
                $path = $upload->storeAs(
                    DigitalDownloads::DIRECTORY.'/'.$product->id,
                    Str::random(16).'.'.strtolower($upload->getClientOriginalExtension()),
                    DigitalDownloads::DISK,
                );

                $product->files()->create([
                    'path' => $path,
                    'name' => $name,
                    'mime' => $upload->getMimeType(),
                    'size' => $upload->getSize(),
                    'sort_order' => $next++,
                ]);
            }
        }

        $this->digital_uploads = [];
        $this->remove_file_ids = [];
        $this->digital_files = $product->files()->get()->map(fn ($f) => [
            'id' => $f->id, 'name' => $f->name, 'kind' => $f->kind(), 'size' => $f->sizeLabel(),
        ])->all();
    }

    #[On('toggle-additional-data')]
    public function toggleAdditionalData(): void
    {
        Setting::set('additional_data_products_enabled', Setting::productAdditionalDataEnabled() ? '0' : '1');
    }

    public function render()
    {
        return view('livewire.admin.products.form', [
            'seesCosts' => AdminAccess::seesCosts(),
            'changesStock' => AdminAccess::changesStock(),
        ])
            ->layout('layouts.admin', ['title' => $this->productId ? 'Edit Product' : 'New Product']);
    }
}
