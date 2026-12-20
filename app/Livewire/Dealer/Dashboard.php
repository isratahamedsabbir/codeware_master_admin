<?php

namespace App\Livewire\Dealer;

use App\Models\Order;
use App\Models\Product;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $dealers = auth()->user()->dealers;
        $dealerIds = $dealers->pluck('id');

        $productsQuery = Product::whereIn('dealer_id', $dealerIds);
        $ordersQuery = Order::whereHas('items.product', fn ($q) => $q->whereIn('dealer_id', $dealerIds));

        return view('livewire.dealer.dashboard', [
            'dealers' => $dealers,
            'productsCount' => (clone $productsQuery)->count(),
            'activeProductsCount' => (clone $productsQuery)->where('status', 'active')->count(),
            'outOfStockCount' => (clone $productsQuery)->where('quantity', '<=', 0)->count(),
            'ordersCount' => (clone $ordersQuery)->count(),
            'recentOrders' => (clone $ordersQuery)
                ->with(['items' => fn ($q) => $q->whereHas('product', fn ($q2) => $q2->whereIn('dealer_id', $dealerIds))])
                ->latest()
                ->take(5)
                ->get(),
        ])->layout('layouts.dealer', ['title' => 'Dashboard', 'hideHeading' => true]);
    }
}
