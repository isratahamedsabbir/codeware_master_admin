<?php

namespace App\Livewire\Admin\Users;

use App\Models\AdminActivityLog;
use App\Models\Booking;
use App\Models\Comment;
use App\Models\Contact;
use App\Models\JobApplication;
use App\Models\Order;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\User;
use App\Models\VoucherPurchase;
use App\Support\AdminAccess;
use App\Support\Features;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Read-only history of one account: what they bought, and everything else the
 * site holds that belongs to them.
 */
class Show extends Component
{
    use WithPagination;

    public User $user;

    #[Url]
    public string $tab = 'orders';

    public function mount(User $user): void
    {
        // "View customers" does not reach staff, dealer or rider accounts.
        abort_unless(Gate::allows('access-admin-system') || User::customers()->whereKey($user->id)->exists(), 404);

        $this->user = $user;
    }

    public function selectTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function render()
    {
        $tabs = $this->tabs();

        // A tab nobody has anything in is not offered; Orders always is.
        $counts = collect($tabs)->map(fn (array $tab) => $tab['query']()->count())
            ->filter(fn (int $count, string $key) => $count > 0 || $key === 'orders');

        $active = $counts->has($this->tab) ? $this->tab : 'orders';

        $records = $tabs[$active]['query']()->latest()->latest('id')->paginate(10);

        $purchases = Order::forCustomer($this->user)->where('status', '!=', 'cancelled');

        return view('livewire.admin.users.show', [
            'tabs' => $counts->map(fn (int $count, string $key) => ['label' => $tabs[$key]['label'], 'count' => $count]),
            'active' => $active,
            'byEmail' => $tabs[$active]['byEmail'] ?? false,
            'records' => $records,
            'rows' => $active === 'orders' ? [] : $records->getCollection()->map($tabs[$active]['row'])->all(),
            'orderCount' => $counts['orders'],
            'purchaseTotal' => (float) (clone $purchases)->sum('total'),
            'lastOrder' => (clone $purchases)->latest()->first(),
            'ordersEnabled' => Features::enabled('orders') && AdminAccess::allowsRoute(auth()->user(), 'admin.orders.show'),
        ])->layout('layouts.admin', ['title' => 'User history']);
    }

    /**
     * Every kind of history. `row` turns a record into what the shared table
     * prints: title, detail, amount, status. `byEmail` marks records that carry
     * no account id and are matched on the address instead.
     *
     * @return array<string, array{label: string, query: callable(): Builder, row?: callable(Model): array<string, ?string>, byEmail?: bool}>
     */
    private function tabs(): array
    {
        $user = $this->user;
        $money = fn ($amount, ?string $currency = null): string => trim(number_format((float) $amount, 2).' '.$currency);
        $english = fn (?Model $model, string $field): ?string => $model?->getTranslation($field, 'en', false) ?: null;

        return [
            'orders' => [
                'label' => 'Orders',
                'query' => fn () => Order::forCustomer($user)->with('items'),
            ],
            'payments' => [
                'label' => 'Payments',
                'query' => fn () => Transaction::with('order')
                    ->whereIn('order_id', Order::forCustomer($user)->select('id')),
                'row' => fn (Transaction $t) => [
                    'title' => $t->reference,
                    'detail' => collect([$t->order?->order_number, $t->payment_method])->filter()->implode(' · '),
                    'amount' => $money($t->amount, $t->currency),
                    'status' => $t->status,
                ],
            ],
            'wishlist' => [
                'label' => 'Wishlist',
                'query' => fn () => $user->wishlists()->getQuery()->with('product'),
                'row' => fn ($w) => [
                    'title' => $english($w->product, 'name') ?? 'Deleted product',
                    'detail' => $w->product?->code,
                    'amount' => $w->product ? $money($w->product->price) : null,
                    'status' => null,
                ],
            ],
            'reviews' => [
                'label' => 'Reviews',
                'query' => fn () => Review::where('user_id', $user->id),
                'row' => fn (Review $r) => [
                    'title' => $r->title ?: class_basename($r->reviewable_type).' review',
                    'detail' => $r->rating.'★ · '.Str::limit((string) $r->body, 120),
                    'amount' => null,
                    'status' => $r->status,
                ],
            ],
            'comments' => [
                'label' => 'Comments',
                'query' => fn () => Comment::where('user_id', $user->id),
                'row' => fn (Comment $c) => [
                    'title' => Str::limit((string) $c->body, 120),
                    'detail' => 'On '.Str::lower(class_basename($c->commentable_type)),
                    'amount' => null,
                    'status' => $c->status,
                ],
            ],
            'vouchers' => [
                'label' => 'Gift vouchers',
                'byEmail' => true,
                'query' => fn () => VoucherPurchase::with('voucher')->where('customer_email', $user->email),
                'row' => fn (VoucherPurchase $v) => [
                    'title' => $v->voucherName(),
                    'detail' => $v->code,
                    'amount' => $money($v->price_paid, $v->currency),
                    'status' => $v->status,
                ],
            ],
            'bookings' => [
                'label' => 'Bookings',
                'byEmail' => true,
                'query' => fn () => Booking::with('service')->where('email', $user->email),
                'row' => fn (Booking $b) => [
                    'title' => $english($b->service, 'name') ?? 'Service booking',
                    'detail' => collect([$b->code, Str::limit((string) $b->message, 100)])->filter()->implode(' · '),
                    'amount' => null,
                    'status' => $b->status,
                ],
            ],
            'messages' => [
                'label' => 'Contact messages',
                'byEmail' => true,
                'query' => fn () => Contact::where('email', $user->email),
                'row' => fn (Contact $c) => [
                    'title' => $c->subject ?: 'Message',
                    'detail' => Str::limit((string) $c->message, 120),
                    'amount' => null,
                    'status' => $c->status,
                ],
            ],
            'applications' => [
                'label' => 'Job applications',
                'byEmail' => true,
                'query' => fn () => JobApplication::with('jobPost')->where('email', $user->email),
                'row' => fn (JobApplication $a) => [
                    'title' => $english($a->jobPost, 'title') ?? 'Job application',
                    'detail' => $a->phone,
                    'amount' => null,
                    'status' => $a->status,
                ],
            ],
            'deliveries' => [
                'label' => 'Deliveries',
                'query' => fn () => $user->assignedDeliveries()->getQuery(),
                'row' => fn (Order $o) => [
                    'title' => $o->order_number,
                    'detail' => $o->customer_name,
                    'amount' => $money($o->total, $o->currency),
                    'status' => $o->status,
                ],
            ],
            'activity' => [
                'label' => 'Admin activity',
                'query' => fn () => AdminActivityLog::where('user_id', $user->id),
                'row' => fn (AdminActivityLog $log) => [
                    'title' => $log->description,
                    'detail' => $log->ip_address,
                    'amount' => null,
                    'status' => $log->action,
                ],
            ],
        ];
    }
}
