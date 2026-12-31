<?php

use App\Livewire\Admin\Categories\Index as CategoriesIndex;
use App\Livewire\Admin\Pages\Index as PagesIndex;
use App\Livewire\Admin\Posts\Index as PostsIndex;
use App\Livewire\Admin\Products\Index as ProductsIndex;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Type;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;

// Product, Post, ProductCategory, and PostCategory are each 1:1 paired with a
// Page. Deleting the entity takes its Page with it; the Page cannot be deleted
// on its own (see App\Support\PageCascade).
// Page has no SoftDeletes trait, so every Page delete below is permanent.

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function createPageCascadeTestPair(string $type, array $entityAttributes = []): array
{
    $entity = match ($type) {
        'product' => Product::factory()->create($entityAttributes),
        'post' => Post::factory()->create($entityAttributes),
        'product_category' => ProductCategory::factory()->create($entityAttributes),
        'post_category' => PostCategory::factory()->create($entityAttributes),
    };

    $fk = match ($type) {
        'product' => ['product_id' => $entity->id],
        'post' => ['post_id' => $entity->id],
        'product_category', 'post_category' => ['category_id' => $entity->id],
    };

    $page = Page::create([
        'type' => $type,
        ...$fk,
        'user_id' => User::factory()->create()->id,
        'title' => ['en' => 'Title'],
        'status' => 'active',
    ]);

    return [$entity, $page];
}

// --- Forward direction: deleting the entity takes its Page with it ---

it('deleting a product via Livewire soft-deletes the product and permanently deletes its paired page', function () {
    [$product, $page] = createPageCascadeTestPair('product');

    Livewire::test(ProductsIndex::class)->call('confirmDelete', $product->id)->call('delete');

    expect(Product::withTrashed()->find($product->id)->trashed())->toBeTrue()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a post via Livewire soft-deletes the post and permanently deletes its paired page', function () {
    [$post, $page] = createPageCascadeTestPair('post');

    Livewire::test(PostsIndex::class)->call('confirmDelete', $post->id)->call('delete');

    expect(Post::withTrashed()->find($post->id)->trashed())->toBeTrue()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a product category via Livewire permanently deletes its paired page (no SoftDeletes on categories)', function () {
    [$category, $page] = createPageCascadeTestPair('product_category');

    Livewire::test(CategoriesIndex::class)->call('confirmDelete', $category->id)->call('delete');

    expect(ProductCategory::find($category->id))->toBeNull()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a post category via Livewire permanently deletes its paired page', function () {
    [$category, $page] = createPageCascadeTestPair('post_category');

    Livewire::test(CategoriesIndex::class)
        ->set('typeFilter', Type::idFor(Type::POST))
        ->call('confirmDelete', $category->id)->call('delete');

    expect(PostCategory::find($category->id))->toBeNull()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a product via the admin REST API soft-deletes the product and permanently deletes its paired page', function () {
    Sanctum::actingAs($this->admin);
    [$product, $page] = createPageCascadeTestPair('product');

    $this->deleteJson("/api/v1/admin/products/{$product->id}")->assertNoContent();

    expect(Product::withTrashed()->find($product->id)->trashed())->toBeTrue()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a post via the admin REST API soft-deletes the post and permanently deletes its paired page', function () {
    Sanctum::actingAs($this->admin);
    [$post, $page] = createPageCascadeTestPair('post');

    $this->deleteJson("/api/v1/admin/posts/{$post->id}")->assertNoContent();

    expect(Post::withTrashed()->find($post->id)->trashed())->toBeTrue()
        ->and(Page::find($page->id))->toBeNull();
});

it('deleting a product category via the admin REST API permanently deletes its paired page', function () {
    Sanctum::actingAs($this->admin);
    [$category, $page] = createPageCascadeTestPair('product_category');

    $this->deleteJson("/api/v1/admin/product-categories/{$category->id}")->assertNoContent();

    expect(ProductCategory::find($category->id))->toBeNull()
        ->and(Page::find($page->id))->toBeNull();
});

// --- Reverse direction: a linked Page cannot be deleted on its own ---

it('does not delete a linked page or its record from the Pages screen', function (string $type) {
    [$entity, $page] = createPageCascadeTestPair($type);

    Livewire::test(PagesIndex::class)->call('confirmDelete', $page->id)
        ->assertSet('deletingId', null)
        ->set('deletingId', $page->id)
        ->set('deleteConfirmation', 'delete')
        ->call('delete')
        ->assertForbidden();

    expect(Page::find($page->id))->not->toBeNull()
        ->and($entity::find($entity->id))->not->toBeNull();
})->with(['product', 'post', 'product_category', 'post_category']);

it('skips linked pages in a bulk delete', function () {
    [$product, $linked] = createPageCascadeTestPair('product');
    $standalone = Page::factory()->create(['type' => 'page']);

    Livewire::test(PagesIndex::class)
        ->set('selectedIds', [$linked->id, $standalone->id])
        ->set('deleteConfirmation', 'delete')
        ->call('bulkDelete');

    expect(Page::find($standalone->id))->toBeNull()
        ->and(Page::find($linked->id))->not->toBeNull()
        ->and(Product::find($product->id))->not->toBeNull();
});

it('deleting a plain standalone page via Livewire does not error and touches no entity', function () {
    $page = Page::factory()->create(['type' => 'page']);

    Livewire::test(PagesIndex::class)->call('confirmDelete', $page->id)
        ->set('deleteConfirmation', 'delete')
        ->call('delete');

    expect(Page::find($page->id))->toBeNull();
});

it('does not delete a linked page via the admin REST API', function (string $type) {
    Sanctum::actingAs($this->admin);
    [$entity, $page] = createPageCascadeTestPair($type);

    $this->deleteJson("/api/v1/admin/pages/{$page->id}")->assertUnprocessable();

    expect(Page::find($page->id))->not->toBeNull()
        ->and($entity::find($entity->id))->not->toBeNull();
})->with(['product', 'post']);

it('deleting a standalone page via the admin REST API works with no linked entity', function () {
    Sanctum::actingAs($this->admin);
    $page = Page::factory()->create(['type' => 'page']);

    $this->deleteJson("/api/v1/admin/pages/{$page->id}")->assertNoContent();

    expect(Page::find($page->id))->toBeNull();
});
