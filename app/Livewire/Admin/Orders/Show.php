<?php

namespace App\Livewire\Admin\Orders;

use App\Models\Order;
use App\Models\User;
use App\Support\AdminAccess;
use App\Support\AdminActivity;
use App\Support\OrderLog;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Show extends Component
{
    public int $orderId;

    #[Validate('required|in:pending,processing,shipped,delivered,cancelled')]
    public string $status = 'pending';

    #[Validate('required|in:pending,paid,failed,refunded')]
    public string $paymentStatus = 'pending';

    /** Assigned delivery rider's user id, '' for none — see assignDeliveryBoy(). */
    public string $deliveryBoyId = '';

    /** Manual adjustment the admin is about to add — see applyAdjustment(). */
    public string $adjustType = 'discount';

    public string $adjustAmount = '';

    public string $adjustNote = '';

    public function mount(int $id): void
    {
        $order = Order::findOrFail($id);

        $this->orderId = $order->id;
        $this->status = $order->status;
        $this->paymentStatus = $order->payment_status;
        $this->deliveryBoyId = (string) ($order->delivery_boy_id ?? '');
    }

    /**
     * Hands the order to a delivery rider (or unassigns it) — the rider then
     * sees it in the delivery portal and completes it with the customer's OTP.
     */
    public function assignDeliveryBoy(): void
    {
        $order = Order::findOrFail($this->orderId);

        if (in_array($order->status, ['delivered', 'cancelled'], true)) {
            $this->addError('deliveryBoyId', "This order is already {$order->status}.");

            return;
        }

        if ($this->deliveryBoyId !== '' && ! User::deliveryBoys()->whereKey($this->deliveryBoyId)->exists()) {
            $this->addError('deliveryBoyId', 'Pick a valid delivery boy.');

            return;
        }

        $order->update(['delivery_boy_id' => $this->deliveryBoyId !== '' ? (int) $this->deliveryBoyId : null]);

        AdminActivity::log('updated', "Order #{$order->order_number}: delivery boy ".($order->delivery_boy_id ? 'assigned' : 'unassigned'));

        $this->dispatch('notify', message: $order->delivery_boy_id ? 'Delivery boy assigned' : 'Delivery boy removed');
    }

    /**
     * Manual price adjustment: a discount (added to `discount`, on top of any
     * coupon) or an extra charge (added to `extra_charge`). The total — and an
     * unpaid transaction's amount — is recomputed from the stored parts.
     */
    public function applyAdjustment(): void
    {
        $this->validate([
            'adjustType' => 'required|in:discount,charge',
            'adjustAmount' => 'required|numeric|gt:0|max:99999999',
        ]);

        $order = Order::findOrFail($this->orderId);

        if (in_array($order->status, ['delivered', 'cancelled'], true) || $order->payment_status === 'paid') {
            $this->addError('adjustAmount', 'The total can only be changed while the order is unpaid and not delivered or cancelled.');

            return;
        }

        $amount = round((float) $this->adjustAmount, 2);
        $discount = (float) $order->discount;
        $charge = (float) $order->extra_charge;

        if ($this->adjustType === 'discount') {
            $discount = round($discount + $amount, 2);
        } else {
            $charge = round($charge + $amount, 2);
        }

        $newTotal = round((float) $order->subtotal - $discount + (float) $order->vat_amount + (float) $order->shipping_cost + $charge, 2);

        if ($newTotal < 0) {
            $this->addError('adjustAmount', 'The discount is more than the order total.');

            return;
        }

        $order->update(['discount' => $discount, 'extra_charge' => $charge, 'total' => $newTotal]);

        $order->transactions()->where('status', 'pending')->update(['amount' => $newTotal]);

        $label = $this->adjustType === 'discount' ? 'discount' : 'extra charge';
        OrderLog::payment($this->adjustType === 'discount' ? 'discount_added' : 'charge_added', $order, ['amount' => (string) $amount, 'total' => (string) $newTotal, 'note' => $this->adjustNote ?: null, 'by_admin' => auth()->id()]);
        AdminActivity::log('updated', "Order #{$order->order_number}: {$label} of {$amount} added");

        $this->reset('adjustAmount', 'adjustNote');
        $this->dispatch('notify', message: ucfirst($label).' applied');
    }

    public function updateStatus(): void
    {
        $this->validate();

        $order = Order::findOrFail($this->orderId);

        if ($this->paymentStatus === 'refunded' && $order->payment_status !== 'refunded' && ! AdminAccess::refunds()) {
            $this->addError('paymentStatus', 'Your role may not refund orders.');

            return;
        }

        if ($this->status === 'cancelled' && $order->status !== 'cancelled' && ! $order->canBeCancelled()) {
            $this->addError('status', "This order can no longer be cancelled — it has already reached \"{$order->status}\".");

            return;
        }

        $before = ['status' => $order->status, 'payment_status' => $order->payment_status];

        try {
            $order->update([
                'status' => $this->status,
                'payment_status' => $this->paymentStatus,
            ]);
        } catch (ValidationException $e) {
            $this->addError('status', $e->validator->errors()->first());

            return;
        }

        if ($before['payment_status'] !== $this->paymentStatus) {
            OrderLog::payment('status_changed', $order, ['from' => $before['payment_status'], 'to' => $this->paymentStatus, 'by_admin' => auth()->id()]);
        }

        if ($before['status'] !== $this->status) {
            OrderLog::payment('order_status_changed', $order, ['from' => $before['status'], 'to' => $this->status, 'by_admin' => auth()->id()]);
        }

        // Payment marked paid outside a real gateway callback (COD collected on
        // delivery, or a structural-placeholder gateway confirmed manually) — log
        // it against the order's transaction so the reporting numbers stay
        // consistent with what's actually on the order.
        if ($this->paymentStatus === 'paid') {
            $order->transactions()->latest()->first()?->update([
                'status' => 'success',
                'paid_at' => now(),
            ]);
        }

        AdminActivity::log('updated', "Order #{$order->order_number}: status updated");

        $this->dispatch('notify', message: 'Order updated successfully');
    }

    /** Manual payment: the TrxID matched the wallet — mark the transaction and the order paid. */
    public function approveTransaction(int $transactionId): void
    {
        $order = Order::findOrFail($this->orderId);
        $transaction = $order->transactions()->whereKey($transactionId)->where('status', 'pending')->firstOrFail();

        $transaction->update(['status' => 'success', 'paid_at' => now()]);
        $order->update(['payment_status' => 'paid']);
        OrderLog::payment('approved', $order, ['trx_id' => $transaction->meta['trx_id'] ?? null, 'amount' => (string) $transaction->amount, 'by_admin' => auth()->id()]);
        $this->paymentStatus = 'paid';

        AdminActivity::log('updated', "Order #{$order->order_number}: payment approved");

        $this->dispatch('notify', message: 'Payment approved');
    }

    /** Manual payment: the TrxID was wrong or never arrived. */
    public function rejectTransaction(int $transactionId): void
    {
        $order = Order::findOrFail($this->orderId);
        $transaction = $order->transactions()->whereKey($transactionId)->where('status', 'pending')->firstOrFail();

        $transaction->update(['status' => 'failed']);
        $order->update(['payment_status' => 'failed']);
        OrderLog::payment('rejected', $order, ['trx_id' => $transaction->meta['trx_id'] ?? null, 'by_admin' => auth()->id()]);
        $this->paymentStatus = 'failed';

        AdminActivity::log('updated', "Order #{$order->order_number}: payment rejected");

        $this->dispatch('notify', message: 'Payment rejected');
    }

    public function render()
    {
        $order = Order::with(['items.product', 'transactions', 'deliveryBoy', 'referrer'])->findOrFail($this->orderId);

        return view('livewire.admin.orders.show', [
            'order' => $order,
            'mayUpdate' => AdminAccess::allows(auth()->user(), ['orders'], 'update'),
            'mayRefund' => AdminAccess::refunds(),
            'deliveryBoys' => User::deliveryBoys()->orderBy('name')->get(['id', 'name', 'email']),
        ])->layout('layouts.admin', ['title' => "Order {$order->order_number}"]);
    }
}
