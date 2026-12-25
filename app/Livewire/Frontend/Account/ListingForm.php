<?php

namespace App\Livewire\Frontend\Account;

use App\Models\District;
use App\Models\MediaLibrary;
use App\Models\Page;
use App\Models\Product;
use App\Support\SafeUpload;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * The storefront "sell something" form: a signed-in customer lists a product
 * with a name, details, district, address, thumbnail, gallery and condition
 * (new/used). Listings carry no stock, and wait for admin approval
 * (status 'pending') before they show in the shop; editing one sends it back
 * for review.
 */
class ListingForm extends Component
{
    use WithFileUploads;

    public ?int $productId = null;

    public string $name = '';

    public string $details = '';

    public string $product_condition = 'new';

    public string $district_id = '';

    public string $address = '';

    public string $price = '';

    /** @var TemporaryUploadedFile|null */
    public $thumb = null;

    /** @var array<int, TemporaryUploadedFile> */
    public array $newImages = [];

    /** The saved thumbnail URL (edit mode). */
    public string $currentThumb = '';

    /** Saved gallery media: [id => url] (edit mode). */
    public array $gallery = [];

    public function mount(?int $productId = null): void
    {
        if (! $productId) {
            return;
        }

        $product = Product::listings()->where('created_by', Auth::id())->with('gallery')->findOrFail($productId);

        $this->productId = $product->id;
        $this->name = (string) $product->getTranslation('name', 'en', true);
        $this->details = (string) $product->getTranslation('description', 'en', true);
        $this->product_condition = $product->product_condition;
        $this->district_id = (string) ($product->district_id ?? '');
        $this->address = (string) $product->address;
        $this->price = (float) $product->price > 0 ? (string) $product->price : '';
        $this->currentThumb = (string) $product->featured_image;
        $this->gallery = $product->gallery->mapWithKeys(fn ($m) => [$m->id => $m->url])->all();
    }

    public function removeGalleryImage(int $id): void
    {
        unset($this->gallery[$id]);
    }

    public function removeNewImage(int $index): void
    {
        unset($this->newImages[$index]);
        $this->newImages = array_values($this->newImages);
    }

    public function save()
    {
        $imageRule = ['image', 'mimes:jpg,jpeg,png,webp,avif', 'max:3072'];

        $this->validate([
            'name' => 'required|string|max:255',
            'details' => 'required|string|max:5000',
            'product_condition' => 'required|in:new,used',
            'district_id' => 'required|integer|exists:districts,id',
            'address' => 'required|string|max:255',
            'price' => 'nullable|numeric|min:0|max:99999999',
            'thumb' => [$this->currentThumb ? 'nullable' : 'required', ...$imageRule],
            'newImages' => 'array|max:10',
            'newImages.*' => $imageRule,
        ]);

        $user = Auth::user();

        $data = [
            'name' => ['en' => trim($this->name), 'bn' => ''],
            'description' => ['en' => trim($this->details), 'bn' => ''],
            'product_condition' => $this->product_condition,
            'district_id' => (int) $this->district_id,
            'address' => trim($this->address),
            'price' => $this->price !== '' ? $this->price : 0,
            'quantity' => null,
            'is_listing' => true,
            'status' => 'pending',
        ];

        if ($this->thumb) {
            $data['featured_image'] = $this->store($this->thumb, $user->id)->url;
        }

        if ($this->productId) {
            $product = Product::listings()->where('created_by', $user->id)->findOrFail($this->productId);
            $product->update($data);
        } else {
            $product = Product::create($data + ['created_by' => $user->id]);
            $this->productId = $product->id;
        }

        $ids = array_keys($this->gallery);
        foreach ($this->newImages as $file) {
            $ids[] = $this->store($file, $user->id)->id;
        }
        $product->gallery()->sync(collect($ids)->values()->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])->all());

        // Every product carries a page: it owns the slug (and SEO). Pending/inactive
        // pages are not public; the admin's approve action flips both.
        $page = Page::firstOrNew(['type' => 'product', 'product_id' => $product->id]);
        $page->fill(['user_id' => $user->id, 'title' => $data['name'], 'status' => 'inactive']);
        $page->save();

        session()->flash('status', __('Your product was submitted and will show in the shop once it is approved.'));

        return $this->redirect(route('account.listings'), navigate: false);
    }

    private function store($file, int $userId): MediaLibrary
    {
        $filename = Str::uuid()->toString().'.'.SafeUpload::extension($file);
        $path = $file->storeAs('listings', $filename, 'public');

        return MediaLibrary::create([
            'filename' => $filename,
            'original_filename' => $file->getClientOriginalName(),
            'path' => $path,
            'disk' => 'public',
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'file_type' => 'image',
            'file_size' => $file->getSize(),
            'uploaded_by' => $userId,
        ]);
    }

    public function render()
    {
        return view('livewire.frontend.account.listing-form', [
            'districts' => District::active()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
