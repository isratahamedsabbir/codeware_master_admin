<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\User;
use App\Support\Crm;
use Illuminate\Database\Eloquent\Model;

/** Sends customers, products and orders to the CRM when they change (see App\Support\Crm). */
class CrmObserver
{
    /** The account fields the CRM is given; a sign-in also saves the user. */
    private const USER_FIELDS = ['name', 'email', 'code', 'is_blocked', 'email_verified_at'];

    public function created(Model $record): void
    {
        // The customer first, so the order finds its buyer in the CRM. The
        // order may also carry a phone number the CRM does not have yet.
        if ($record instanceof Order && $record->user) {
            Crm::queue($record->user);
        }

        Crm::queue($record);
    }

    public function updated(Model $record): void
    {
        if ($record instanceof User && ! $record->wasChanged(self::USER_FIELDS)) {
            return;
        }

        Crm::queue($record);
    }

    public function deleted(Model $record): void
    {
        Crm::queue($record);
    }

    public function restored(Model $record): void
    {
        Crm::queue($record);
    }
}
