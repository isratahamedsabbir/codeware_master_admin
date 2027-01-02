<?php

namespace App\Services\Crm;

use App\Models\CrmLink;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderPlacement;
use App\Support\Crm;
use App\Support\Locale;
use App\Support\OrderLog;
use App\Support\PaymentMethods;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Applies what the CRM sends. Every call is an upsert keyed on the CRM's own id
 * (`external_id`), so the CRM may repeat a request without making duplicates.
 *
 * Our id is called `site_id`, never `id`: a CRM that puts its own id there would
 * otherwise overwrite some other record.
 *
 * A key that is sent is written, a key that is not sent is left alone. Changes go
 * through the same rules as the admin's own: stock through Stock, orders through
 * OrderPlacement, prices never taken from the request for an order.
 */
class CrmInbound
{
    public function __construct(private OrderPlacement $placement) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: Model, 1: bool} the record and whether it was created
     */
    public function upsert(string $resource, array $input): array
    {
        $externalId = (string) Validator::validate($input, ['external_id' => 'required|max:191'], [], [])['external_id'];

        // Two deliveries of the same record at once must not create it twice.
        return Cache::lock('crm:in:'.$resource.':'.sha1($externalId), 60)->block(10, fn () => DB::transaction(function () use ($resource, $input, $externalId) {
            $existing = $this->find($resource, $externalId, $input);

            $record = match ($resource) {
                'customer' => $this->customer($existing, $input),
                'product' => $this->product($existing, $input),
                'order' => $this->order($existing, $input),
            };

            $record = Crm::query($resource)->findOrFail($record->getKey());

            // Remembering the result as "already in the CRM" is what stops this
            // change from being sent straight back.
            CrmLink::updateOrCreate(
                ['resource' => $resource, 'record_id' => $record->getKey()],
                ['external_id' => $externalId, 'last_hash' => CrmPayload::hash(CrmPayload::make($record)), 'last_synced_at' => now()],
            );

            return [$record, $existing === null];
        }));
    }

    /** By the CRM's id, then ours, then whatever else identifies the record. */
    private function find(string $resource, string $externalId, array $input): ?Model
    {
        $link = CrmLink::forExternal($resource, $externalId);

        if ($link && ($record = Crm::query($resource)->find($link->record_id))) {
            return $record;
        }

        $link?->delete(); // Its record is gone.

        $keys = match ($resource) {
            'customer' => ['site_id', 'code', 'email'],
            'product' => ['site_id', 'code', 'sku'],
            'order' => ['site_id', 'order_number'],
        };

        foreach ($keys as $key) {
            $value = $input[$key] ?? null;

            if (! is_scalar($value) || blank($value)) {
                continue;
            }

            $record = Crm::query($resource)->where($key === 'site_id' ? 'id' : $key, $key === 'email' ? Str::lower((string) $value) : $value)->first();

            if ($record) {
                $linked = CrmLink::externalId($resource, $record->getKey());
                abort_if($linked !== null && $linked !== $externalId, 409, "This {$resource} is already linked to CRM record {$linked}.");

                return $record;
            }

            // Our own id came back but nothing has it: creating a new record would hide the mistake.
            if (in_array($key, ['site_id', 'code', 'order_number'], true)) {
                abort(404, ucfirst($resource)." with {$key} {$value} was not found.");
            }
        }

        return null;
    }

    private function customer(?User $user, array $input): User
    {
        $data = Validator::validate($input, [
            'name' => [$user ? 'sometimes' : 'required', 'required', 'string', 'max:255'],
            'email' => [$user ? 'sometimes' : 'required', 'required', 'email', 'max:255'],
        ]);

        if ($user) {
            // The email is what the customer signs in with.
            if (isset($data['email']) && Str::lower($data['email']) !== $user->email) {
                throw ValidationException::withMessages(['email' => 'A customer\'s email can only be changed on the site.']);
            }

            $user->update(Arr::only($data, ['name']));

            return $user;
        }

        // Still taken: it is a staff, dealer or rider account, which the CRM cannot touch.
        if (User::where('email', Str::lower($data['email']))->exists()) {
            throw ValidationException::withMessages(['email' => 'This email belongs to an account the CRM cannot manage.']);
        }

        // Nobody knows this password: the customer sets one with "forgot password".
        return User::create([...$data, 'password' => Str::password(40)]);
    }

    private function product(?Product $product, array $input): Product
    {
        // A plain name is the primary language's.
        if (is_string($input['name'] ?? null)) {
            $input['name'] = [Locale::primary() => $input['name']];
        }

        $data = Validator::validate($input, [
            'name' => [$product ? 'sometimes' : 'required', 'required', 'array'],
            'name.*' => 'nullable|string|max:255',
            'sku' => ['sometimes', 'nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:64', Rule::unique('products', 'barcode')->ignore($product?->id)],
            'price' => [$product ? 'sometimes' : 'required', 'required', 'numeric', 'min:0', 'max:99999999'],
            'discount_price' => 'sometimes|nullable|numeric|min:0|max:99999999',
            'quantity' => 'sometimes|required|integer|min:0|max:4000000000',
            'status' => 'sometimes|required|in:active,inactive',
            'variations' => 'sometimes|array',
            'variations.*.sku' => 'required|string|max:100',
            'variations.*.price' => 'sometimes|required|numeric|min:0|max:99999999',
            'variations.*.discount_price' => 'sometimes|nullable|numeric|min:0|max:99999999',
            'variations.*.quantity' => 'sometimes|required|integer|min:0|max:4000000000',
        ]);

        if (isset($data['name']) && array_filter($data['name']) === [] && ! $product) {
            throw ValidationException::withMessages(['name' => 'The name is required.']);
        }

        $price = (float) ($data['price'] ?? $product?->price);

        if (isset($data['discount_price']) && (float) $data['discount_price'] >= $price) {
            throw ValidationException::withMessages(['discount_price' => 'The discount price must be lower than the price.']);
        }

        $values = Arr::only($data, ['sku', 'barcode', 'price', 'discount_price', 'status']);

        if (isset($data['name'])) {
            // Keeps the languages the CRM did not send.
            $values['name'] = array_filter($data['name']) + ($product?->getTranslations('name') ?? []);
        }

        if ($product) {
            // Locked so that an order taking stock right now is not overwritten.
            $product = Product::withTrashed()->lockForUpdate()->findOrFail($product->id);
            $product->fill($values);
        } else {
            // Off the shelf until someone has looked at it, unless the CRM says otherwise.
            $product = new Product([...$values, 'status' => $values['status'] ?? 'inactive', 'quantity' => 0]);
        }

        $product->variations = $this->pricedVariations($product, $data['variations'] ?? []);
        $product->save();

        $this->syncPage($product);
        $this->syncStock($product, $data);

        return $product;
    }

    /**
     * The product's own combinations with the CRM's prices, matched by sku. The
     * CRM cannot add or remove options: those also need attributes and images.
     *
     * @param  array<int, array<string, mixed>>  $changes
     * @return array<int, array<string, mixed>>|null
     */
    private function pricedVariations(Product $product, array $changes): ?array
    {
        $rows = $product->variations;

        foreach ($changes as $i => $change) {
            $at = $this->variationIndex($product, $change['sku']);

            if ($at === null) {
                throw ValidationException::withMessages(["variations.{$i}.sku" => "This product has no option with sku {$change['sku']}."]);
            }

            $rows[$at] = [...$rows[$at], ...Arr::only($change, ['price', 'discount_price'])];
        }

        return $rows;
    }

    private function variationIndex(Product $product, string $sku): ?int
    {
        foreach ($product->variations ?? [] as $i => $row) {
            if (($row['sku'] ?? null) === $sku) {
                return $i;
            }
        }

        return null;
    }

    /** Every correction is a stock movement, so Inventory shows where the number came from. */
    private function syncStock(Product $product, array $data): void
    {
        foreach ($data['variations'] ?? [] as $change) {
            if (! isset($change['quantity'])) {
                continue;
            }

            $row = $product->variations[$this->variationIndex($product, $change['sku'])];
            $difference = (int) $change['quantity'] - (int) ($row['quantity'] ?? 0);

            if ($difference !== 0) {
                Stock::adjust($product, $difference, 'adjustment', array_map('strval', $row['attributes'] ?? []), 'CRM');
            }
        }

        if (isset($data['quantity']) && ($difference = (int) $data['quantity'] - (int) $product->quantity) !== 0) {
            Stock::adjust($product, $difference, 'adjustment', [], 'CRM');
        }
    }

    /** A product's address, title and status live on its paired page. */
    private function syncPage(Product $product): void
    {
        $page = Page::where('type', 'product')->where('product_id', $product->id)->first();
        $values = ['title' => $product->getTranslations('name'), 'status' => $product->status];

        if ($page) {
            $page->update($values);

            return;
        }

        Page::create([
            ...$values,
            'type' => 'product',
            'product_id' => $product->id,
            'user_id' => User::role('admin')->orderBy('id')->value('id') ?? abort(500, 'The site has no admin account.'),
        ]);
    }

    private function order(?Order $order, array $input): Order
    {
        $changes = Validator::validate($input, [
            'status' => ['sometimes', 'required', Rule::in(Order::STATUSES)],
            'payment_status' => ['sometimes', 'required', Rule::in(Order::PAYMENT_STATUSES)],
            'notes' => 'sometimes|nullable|string|max:1000',
        ]);

        $order ??= $this->placeOrder($input);
        $before = $order->only(['status', 'payment_status']);

        if (($changes['status'] ?? null) === 'cancelled' && $order->status !== 'cancelled' && ! $order->canBeCancelled()) {
            throw ValidationException::withMessages(['status' => "The order is already {$order->status} and can no longer be cancelled."]);
        }

        // Stock is given back or taken again by Order itself.
        $order->update($changes);

        foreach (['status' => 'order_status_changed', 'payment_status' => 'status_changed'] as $field => $event) {
            if ($order->{$field} !== $before[$field]) {
                OrderLog::payment($event, $order, ['from' => $before[$field], 'to' => $order->{$field}, 'by' => 'crm']);
            }
        }

        // As when an admin marks it paid, so that reports agree with the order.
        if ($order->payment_status === 'paid' && $before['payment_status'] !== 'paid') {
            $order->transactions()->latest()->first()?->update(['status' => 'success', 'paid_at' => now()]);
        }

        return $order;
    }

    /** A sale made in the CRM (by phone, say). Priced by the site, like every other order. */
    private function placeOrder(array $input): Order
    {
        $data = Validator::validate($input, [
            'customer.external_id' => 'nullable|max:191',
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email|max:255',
            'customer.phone' => 'required|string|max:30',
            'shipping_address' => 'nullable|string|max:2000',
            'shipping_method_id' => 'nullable|integer',
            'payment_method' => ['required', 'string', Rule::in(array_keys(PaymentMethods::available()))],
            'coupon_code' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1|max:200',
            'items.*.product_id' => 'required_without:items.*.sku|nullable|integer',
            'items.*.sku' => 'nullable|string|max:100',
            'items.*.quantity' => 'required|integer|min:1|max:1000',
            'items.*.attributes' => 'sometimes|array|max:10',
            'items.*.attributes.*' => 'required|string|max:190',
        ]);

        $order = $this->placement->placeProducts(
            collect($data['items'])->map(fn (array $item, int $i) => $this->line($item, $i))->all(),
            [
                'customer_name' => $data['customer']['name'],
                'customer_email' => $data['customer']['email'],
                'customer_phone' => $data['customer']['phone'],
                'shipping_address' => $data['shipping_address'] ?? null,
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
            ],
            $data['coupon_code'] ?? null,
            $data['shipping_method_id'] ?? null,
            onBehalfOfCustomer: true,
            source: 'crm',
        );

        // Otherwise the buyer would go back to the CRM as a customer it does not know.
        $buyer = (string) ($data['customer']['external_id'] ?? '');

        if ($buyer !== '' && $order->user_id
            && CrmLink::externalId('customer', $order->user_id) === null
            && CrmLink::forExternal('customer', $buyer) === null) {
            CrmLink::updateOrCreate(
                ['resource' => 'customer', 'record_id' => $order->user_id],
                ['external_id' => $buyer, 'last_synced_at' => now()],
            );
        }

        return $order;
    }

    /** @return array{product_id: int, quantity: int, attributes: array<string, string>} */
    private function line(array $item, int $i): array
    {
        $sellable = Product::where('status', 'active')->where('is_upcoming', false);
        $attributes = $item['attributes'] ?? [];

        if (filled($item['product_id'] ?? null)) {
            $product = $sellable->find($item['product_id']);
        } else {
            $sku = $item['sku'];
            $product = (clone $sellable)->where('sku', $sku)->first();

            // Or the sku of one option of a product.
            if (! $product && ($product = $sellable->whereJsonContains('variations', ['sku' => $sku])->first())) {
                $attributes = $product->variations[$this->variationIndex($product, $sku)]['attributes'] ?? [];
            }
        }

        if (! $product) {
            throw ValidationException::withMessages(["items.{$i}" => 'This product does not exist or is not for sale.']);
        }

        if ($attributes === [] && $product->hasVisibleVariations()) {
            throw ValidationException::withMessages(["items.{$i}" => 'This product has options: send the sku of the option, or its attributes.']);
        }

        return ['product_id' => $product->id, 'quantity' => (int) $item['quantity'], 'attributes' => $attributes];
    }
}
