<?php

namespace App\Livewire\Delivery;

use App\Livewire\Dealer\Profile as DealerProfile;
use App\Models\UserDocument;

/**
 * The rider's own profile — identical to the dealer portal's (name, photo,
 * signature, documents, password; nothing dealer-specific in it), just
 * rendered inside the delivery portal's layout.
 */
class Profile extends DealerProfile
{
    public function render()
    {
        return view('livewire.dealer.profile', [
            'user' => auth()->user(),
            'documents' => UserDocument::where('user_id', auth()->id())->latest()->get(),
        ])->layout('layouts.delivery', ['title' => 'My Profile']);
    }
}
