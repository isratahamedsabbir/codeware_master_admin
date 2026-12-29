<?php

use App\Livewire\Admin\Categories\Index as CategoriesIndex;
use App\Livewire\Admin\Permissions\Index as PermissionsIndex;
use App\Livewire\Admin\Posts\Index as PostsIndex;
use App\Models\Category;
use App\Models\Post;
use App\Models\Type;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\TypeSeeder;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

// A custom role gets exactly the permissions ticked for it: by URL, by Livewire
// action and by API, not only in the sidebar.

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $role = Role::create(['name' => 'editor', 'guard_name' => 'web', 'status' => 'active']);
    $role->syncPermissions([
        'access admin panel',
        'view product categories', 'create product categories', 'update product categories',
    ]);

    $this->editor = User::factory()->create();
    $this->editor->assignRole('editor');
    $this->actingAs($this->editor);
});

it('opens only the screens the role has a permission for', function () {
    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('admin.categories'))->assertOk();
    $this->get(route('admin.categories.create'))->assertOk();

    foreach ([
        'admin.posts', 'admin.posts.create', 'admin.posts.export', 'admin.products', 'admin.pages',
        'admin.media-library', 'admin.services', 'admin.product-attributes', 'admin.developer-guide', 'admin.tags', 'admin.roles', 'admin.permissions', 'admin.users',
    ] as $route) {
        $this->get(route($route))->assertForbidden();
    }
});

it('refuses Livewire actions on a section without permission', function () {
    $post = Post::factory()->create();

    Livewire::test(PostsIndex::class)->call('confirmDelete', $post->id)->assertForbidden();

    expect($post->fresh()->trashed())->toBeFalse();
});

it('checks a category action against the type of the category', function () {
    $this->seed(TypeSeeder::class);

    $product = Category::create(['type_id' => Type::idFor(Type::PRODUCT), 'name' => ['en' => 'P'], 'status' => 'active']);
    $blog = Category::create(['type_id' => Type::idFor(Type::POST), 'name' => ['en' => 'B'], 'status' => 'active']);

    Livewire::test(CategoriesIndex::class)->call('toggleStatus', $product->id)->assertOk();
    Livewire::test(CategoriesIndex::class)->call('toggleStatus', $blog->id)->assertForbidden();
    Livewire::test(CategoriesIndex::class)->call('confirmDelete', $product->id)->assertForbidden();

    expect($blog->fresh()->status)->toBe('active');
});

it('applies the same permissions to the admin API', function () {
    Sanctum::actingAs($this->editor, ['*']);

    $this->getJson(route('api.v1.admin.product-categories.index'))->assertOk();
    $this->deleteJson(route('api.v1.admin.product-categories.destroy', 1))->assertForbidden();

    foreach (['posts', 'pages', 'products', 'contacts', 'subscribers', 'media', 'users'] as $resource) {
        $this->getJson(route("api.v1.admin.{$resource}.index"))->assertForbidden();
    }
});

it('opens the developer guide and product attributes once their permission is ticked', function () {
    Role::findByName('editor', 'web')->givePermissionTo('view developer guide', 'view product attributes');

    $this->get(route('admin.developer-guide'))->assertOk();
    $this->get(route('admin.product-attributes'))->assertOk();
    $this->get(route('admin.product-attributes.create'))->assertForbidden();
    $this->get(route('admin.products'))->assertForbidden();
});

it('lets an admin switch a role\'s permissions from the permissions screen without touching its panel access', function () {
    $this->actingAs(User::factory()->admin()->create());
    $role = Role::findByName('editor', 'web');

    Livewire::test(PermissionsIndex::class)
        ->call('selectRole', $role->id)
        ->assertSee('Can view')
        ->set('selected', ['view tags'])
        ->call('save')
        ->assertHasNoErrors();

    expect($role->fresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['access admin panel', 'view tags']);

    Livewire::test(PermissionsIndex::class)
        ->call('selectRole', Role::findByName('admin', 'web')->id)
        ->call('save')
        ->assertForbidden();
});

it('keeps the permissions screen closed to other roles', function () {
    Livewire::test(PermissionsIndex::class)->call('save')->assertForbidden();
});
