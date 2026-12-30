<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferDownloadController extends Controller
{
    /** Files hold customer data: only whoever asked for one may fetch it. */
    public function __invoke(Request $request, DataTransfer $transfer): StreamedResponse
    {
        abort_unless($transfer->user_id === $request->user()->id, 404);
        abort_unless($transfer->file_path && Storage::disk('local')->exists($transfer->file_path), 404);

        return Storage::disk('local')->download($transfer->file_path, $transfer->file_name, ['Content-Type' => 'text/csv']);
    }
}
