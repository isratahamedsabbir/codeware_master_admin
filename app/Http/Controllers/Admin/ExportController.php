<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ExportCsvFile;
use App\Models\DataTransfer;
use App\Services\Export\CsvExporter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every "Export CSV" link. The route says which exporter it is (and carries the
 * feature/permission middleware); the query string is the screen's filters or
 * bulk selection. The file itself is written on the queue.
 */
class ExportController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var CsvExporter $exporter */
        $exporter = app($request->route()->defaults['exporter']);

        // Header row only, for the import modal: nothing to queue.
        if ($request->boolean('template')) {
            return $exporter->template();
        }

        $transfer = DataTransfer::create([
            'user_id' => $request->user()->id,
            'direction' => DataTransfer::EXPORT,
            'handler' => $exporter::class,
            'label' => $exporter->label(),
            'options' => [
                'filters' => $request->query(),
                'link' => $request->headers->get('referer'),
            ],
        ]);

        ExportCsvFile::dispatch($transfer->id);

        return $request->expectsJson()
            ? response()->json(['id' => $transfer->id, 'message' => 'Export started. It downloads when ready.'], 202)
            : back(fallback: route('admin.dashboard'));
    }
}
