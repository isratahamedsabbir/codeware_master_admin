<?php

use App\Http\Controllers\InvoiceController;
use App\Livewire\Dealer\Auth\Login;
use App\Livewire\Dealer\Chat;
use App\Livewire\Dealer\Dashboard;
use App\Livewire\Dealer\Orders\Index as OrdersIndex;
use App\Livewire\Dealer\Orders\Show as OrdersShow;
use App\Livewire\Dealer\Products\Form as ProductsForm;
use App\Livewire\Dealer\Products\Index as ProductsIndex;
use App\Livewire\Dealer\Profile;
use App\Livewire\Security\MfaRequired;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Its own login — not Fortify's shared one — so the dealer portal is a fully
// separate panel, not just a gated area behind the admin's login page.
Route::get('/login', Login::class)->name('login');

Route::post('/logout', function (Request $request) {
    Auth::guard('web')->logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('dealer.login');
})->middleware('auth')->name('logout');

// Forced MFA enrolment for this portal — see the identical route in
// routes/admin.php. Behind 'auth' + the dealer gate but not behind 'mfa', which
// is what makes the policy satisfiable at all.
Route::get('/mfa-required', MfaRequired::class)
    ->middleware(['auth', 'can:access-dealer-portal'])
    ->name('mfa.required');

// 'mfa' last for the same reason as in the admin panel: it only ever sees a
// request that already passed 'auth' and the dealer gate, which is how it knows
// this account belongs to the dealer audience (App\Support\Mfa::audiencesFor).
Route::middleware(['auth', 'can:access-dealer-portal', 'default-password', 'mfa'])->group(function () {
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/profile', Profile::class)->name('profile');

    Route::get('/chat', Chat::class)->name('chat');

    Route::get('/products', ProductsIndex::class)->name('products');
    Route::get('/products/create', ProductsForm::class)->name('products.create');
    Route::get('/products/{id}/edit', ProductsForm::class)->name('products.edit');

    Route::get('/orders', OrdersIndex::class)->name('orders');
    Route::get('/orders/{orderId}', OrdersShow::class)->name('orders.show');
    Route::get('/orders/{order}/invoice', [InvoiceController::class, 'dealerShow'])->name('orders.invoice');
    Route::get('/orders/{order}/invoice/download', [InvoiceController::class, 'dealerDownload'])->name('orders.invoice.download');
});
