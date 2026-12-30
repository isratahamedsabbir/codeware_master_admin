<?php

namespace App\Services\Export;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OrderCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        $ids = $this->ids($filters);
        $search = (string) ($filters['search'] ?? '');
        $status = (string) ($filters['status'] ?? '');
        $paymentStatus = (string) ($filters['payment_status'] ?? '');
        $paymentMethod = (string) ($filters['payment_method'] ?? '');
        $from = (string) ($filters['from'] ?? '');
        $to = (string) ($filters['to'] ?? '');
        $product = (string) ($filters['product'] ?? '');
        $priceMin = (string) ($filters['price_min'] ?? '');
        $priceMax = (string) ($filters['price_max'] ?? '');

        return Order::query()
            ->when($ids !== [], fn ($q) => $q->whereIn('id', $ids), function ($q) use ($search, $status, $paymentStatus, $paymentMethod, $from, $to, $product, $priceMin, $priceMax) {
                $q->when($search, fn ($q) => $q
                    ->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%"))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->when($paymentStatus, fn ($q) => $q->where('payment_status', $paymentStatus))
                    ->when($paymentMethod, fn ($q) => $q->where('payment_method', $paymentMethod))
                    ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
                    ->when($product, fn ($q) => $q->whereHas('items', fn ($q2) => $q2->where('product_id', $product)))
                    ->when($priceMin !== '', fn ($q) => $q->where('total', '>=', $priceMin))
                    ->when($priceMax !== '', fn ($q) => $q->where('total', '<=', $priceMax));
            })
            ->latest()
            ->orderByDesc('id');
    }

    public function headers(): array
    {
        return ['Order #', 'Customer', 'Email', 'Payment Method', 'Payment Status', 'Order Status', 'Subtotal', 'Total', 'Currency', 'Placed At'];
    }

    public function row(Model $record): array
    {
        /** @var Order $order */
        $order = $record;

        return [
            $order->order_number,
            $order->customer_name,
            $order->customer_email,
            $order->payment_method,
            $order->payment_status,
            $order->status,
            $order->subtotal,
            $order->total,
            $order->currency,
            $order->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'orders-report';
    }
}
