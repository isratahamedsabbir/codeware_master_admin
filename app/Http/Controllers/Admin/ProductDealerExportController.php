<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductDealer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductDealerExportController extends Controller
{
    /**
     * Streams the given dealer ids as CSV — triggered by the "Export" button
     * in the bulk-selection toolbar on the Product Dealers screen (see
     * Livewire\Admin\ProductDealers\Index::$selectedIds), so this always
     * exports an explicit selection rather than the whole table.
     */
    public function export(Request $request): StreamedResponse
    {
        $ids = array_map('intval', (array) $request->query('ids', []));

        $dealers = ProductDealer::query()
            ->whereIn('id', $ids)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $filename = 'product-dealers-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($dealers) {
            $handle = fopen('php://output', 'w');

            // A UTF-8 BOM so Excel doesn't mangle non-Latin (e.g. Bengali) text.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['ID', 'Name', 'Mobile', 'Email', 'Address', 'Status', 'Created At']);

            foreach ($dealers as $dealer) {
                fputcsv($handle, [
                    $dealer->id,
                    $dealer->name,
                    $dealer->mobile,
                    $dealer->email,
                    $dealer->address,
                    $dealer->status,
                    $dealer->created_at?->toDateTimeString(),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
