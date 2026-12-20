<?php

namespace App\Livewire\Dealer\Orders;

use App\Concerns\HasPerPage;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasPerPage, WithPagination;

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $dealerIds = Auth::user()->dealers()->pluck('product_dealers.id');

        // Only ever loads each order's items belonging to these dealers — a
        // dealer never sees another dealer's line items within a shared order,
        // matching Show::mount()'s same scoping.
        $orders = Order::whereHas('items.product', fn ($q) => $q->whereIn('dealer_id', $dealerIds))
            ->when($this->search, fn ($q) => $q->where('order_number', 'like', "%{$this->search}%"))
            ->with(['items' => fn ($q) => $q->whereHas('product', fn ($q2) => $q2->whereIn('dealer_id', $dealerIds))])
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.dealer.orders.index', [
            'orders' => $orders,
        ])->layout('layouts.dealer', ['title' => 'Orders']);
    }
}
