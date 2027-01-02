<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Type;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Component;

use function Livewire\on;

/**
 * The permission check for Livewire actions. Route middleware only sees the page
 * load: every click afterwards goes to /livewire/update and can name any public
 * method, so hiding a button protects nothing on its own.
 */
class AdminLivewireGuard
{
    private const NAMESPACE = 'App\\Livewire\\Admin\\';

    /** Components every panel user may use (screens and header widgets). */
    private const OPEN = [
        'Dashboard', 'Profile', 'About', 'LocaleSwitcher',
        'Auth\\', 'Chat\\', 'Notifications\\',
        // Scoped to the signed-in user's own imports and exports.
        'DataTransfers\\',
        // Embedded in other forms; MediaLibraryPolicy authorizes its writes.
        'MediaLibrary\\PickerModal',
    ];

    /** Components whose permission is not their folder's: an AdminAccess::SCREENS key. */
    private const SCREENS = [
        'Orders\\Pos' => 'orders.pos',
        'Users\\Form' => 'users.edit',
    ];

    /** The public property holding the id of the record a form is editing. */
    private const ID_PROPERTIES = [
        'advertisements' => 'advertisementId',
        'categories' => 'categoryId',
        'coupons' => 'couponId',
        'discounts' => 'discountId',
        'flash-deals' => 'flashDealId',
        'inventory' => 'adjustingId',
        'shipping-methods' => 'shippingMethodId',
        'vouchers' => 'voucherId',
        'cms' => 'cmsId',
        'groups' => 'groupId',
        'pages' => 'pageId',
        'portfolio' => 'itemId',
        'posts' => 'postId',
        'product-attributes' => 'attributeId',
        'product-brands' => 'brandId',
        'product-dealers' => 'dealerId',
        'products' => 'productId',
        'services' => 'serviceId',
        'tags' => 'tagId',
        'types' => 'typeId',
    ];

    public static function register(): void
    {
        on('hydrate', function (Component $component) {
            self::check($component);
        });

        on('call', function (Component $component, string $method, array $params) {
            self::check($component, $method, $params);
        });
    }

    /** @param  array<int, mixed>  $params */
    private static function check(Component $component, ?string $method = null, array $params = []): void
    {
        if (! str_starts_with($component::class, self::NAMESPACE)) {
            return;
        }

        $name = Str::after($component::class, self::NAMESPACE);
        $user = auth()->user();

        if (Str::startsWith($name, self::OPEN) || $user?->hasRole('admin')) {
            return;
        }

        // The header's shop switch renders for everyone, but only an admin flips it.
        if ($name === 'ShopToggle') {
            abort_if($method === 'toggle', 403);

            return;
        }

        if (str_starts_with($name, 'FileManager\\')) {
            abort_unless($user?->can('view-file-manager'), 403);

            return;
        }

        $section = Str::kebab(Str::before($name, '\\'));
        $nouns = isset(self::SCREENS[$name])
            ? AdminAccess::SCREENS[self::SCREENS[$name]]
            : AdminAccess::SECTIONS[$section] ?? null;

        abort_if($nouns === null, 403);

        // Rendering and property updates: any permission on the section.
        if ($method === null) {
            abort_unless(AdminAccess::allows($user, $nouns, AdminAccess::VERBS), 403);

            return;
        }

        $verbs = self::verbs($component, $section, $method);

        if ($section === 'categories') {
            self::checkCategory($component, $user, $method, $params, $verbs);

            return;
        }

        abort_unless(AdminAccess::allows($user, $nouns, $verbs), 403);
    }

    /** @return array<int, string>  verbs, any one of which permits the method */
    private static function verbs(Component $component, string $section, string $method): array
    {
        $editing = ! empty($component->{self::ID_PROPERTIES[$section] ?? 'editingId'} ?? null);

        return match (true) {
            // Livewire internals, paging and read-only panels.
            str_starts_with($method, '$'), str_starts_with($method, '__'),
            (bool) preg_match('/^(view|close|showContact$|setLevel$|goto|nextPage|previousPage|setPage|resetPage|resetFilters|clear(Filters|Selection)|toggleSelect|refreshImport|selectPage|selectTab|selectMedia|ctrlSelectMedia|selectAllOnPage|downloadMedia)/', $method) => ['view'],
            (bool) preg_match('/^(delete|confirmDelete|bulkDelete|confirmBulkDelete)/', $method) => ['delete'],
            (bool) preg_match('/^save(AndOpenPageBuilder)?$/', $method) => [$editing ? 'update' : 'create'],
            (bool) preg_match('/^(create|openCreate|importCsv|openImport)/', $method) => ['create'],
            // In-memory form helpers (add a row, generate variations, …).
            (bool) preg_match('/^(add|remove|generate|edit|resetForm)/', $method) => ['create', 'update'],
            default => ['update'],
        };
    }

    /**
     * Product and blog categories share one screen but not one permission, so the
     * check follows the type of the records the action touches.
     *
     * @param  array<int, mixed>  $params
     * @param  array<int, string>  $verbs
     */
    private static function checkCategory(Component $component, ?User $user, string $method, array $params, array $verbs): void
    {
        if ($verbs === ['view']) {
            abort_unless(AdminAccess::allows($user, AdminAccess::SECTIONS['categories'], 'view'), 403);

            return;
        }

        $ids = array_filter([
            $component->categoryId ?? null,
            $component->deletingId ?? null,
            ...(str_contains($method, 'Bulk') || str_starts_with($method, 'bulk') ? ($component->selected ?? []) : []),
            ...($method === 'reorder' ? array_keys((array) ($params[0] ?? [])) : []),
            is_numeric($params[0] ?? null) ? $params[0] : null,
        ]);

        $typeIds = Category::whereIn('id', $ids)->pluck('type_id')
            // The type a form is about to save the record as.
            ->push($component->typeId ?? null)
            ->filter()
            ->unique();

        $nouns = $typeIds->map(fn ($typeId) => (int) $typeId === (int) Type::idFor(Type::PRODUCT) ? 'product categories' : 'post categories')
            ->unique();

        abort_if($nouns->isEmpty() && ! AdminAccess::allows($user, AdminAccess::SECTIONS['categories'], $verbs), 403);

        foreach ($nouns as $noun) {
            abort_unless(AdminAccess::allows($user, [$noun], $verbs), 403);
        }
    }
}
