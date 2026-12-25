<?php

namespace App\Livewire\Frontend\Account;

use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

/** The customer's own submitted products, with their review status. */
class Listings extends Component
{
    use WithPagination;

    public function delete(int $id): void
    {
        $product = Product::listings()->where('created_by', Auth::id())->findOrFail($id);
        $product->page?->delete();
        $product->delete();

        $this->dispatch('notify', message: __('Product deleted.'), type: 'success');
    }

    public function render()
    {
        return view('livewire.frontend.account.listings', [
            'products' => Product::listings()
                ->where('created_by', Auth::id())
                ->with('district')
                ->latest('id')
                ->paginate(10),
        ]);
    }
}
