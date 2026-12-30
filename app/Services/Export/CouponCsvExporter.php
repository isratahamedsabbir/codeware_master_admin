<?php

namespace App\Services\Export;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CouponCsvExporter extends CsvExporter
{
    public function query(array $filters): Builder
    {
        return Coupon::query()
            ->whereIn('id', $this->ids($filters))
            ->orderByDesc('id');
    }

    public function headers(): array
    {
        return ['ID', 'Code', 'Type', 'Value', 'Min Order Amount', 'Max Uses', 'Used Count', 'Expires At', 'Status', 'Created At'];
    }

    public function row(Model $record): array
    {
        /** @var Coupon $coupon */
        $coupon = $record;

        return [
            $coupon->id,
            $coupon->code,
            $coupon->type,
            $coupon->value,
            $coupon->min_order_amount,
            $coupon->max_uses,
            $coupon->used_count,
            $coupon->expires_at?->toDateTimeString(),
            $coupon->status,
            $coupon->created_at?->toDateTimeString(),
        ];
    }

    public function fileBaseName(): string
    {
        return 'coupons';
    }
}
