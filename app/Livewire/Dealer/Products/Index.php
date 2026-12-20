<?php

namespace App\Livewire\Dealer\Products;

use App\Concerns\HasPerPage;
use App\Models\Product;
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

        $products = Product::withTrashed()
            ->whereIn('dealer_id', $dealerIds)
            ->with('brand')
            ->when($this->search, fn ($q) => $q->where('name->en', 'like', "%{$this->search}%"))
            ->orderByDesc('updated_at')
            ->paginate($this->perPage);

        return view('livewire.dealer.products.index', [
            'products' => $products,
        ])->layout('layouts.dealer', ['title' => 'Products']);
    }
}
