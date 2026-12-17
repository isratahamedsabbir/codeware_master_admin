<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductFile;
use App\Support\DigitalDownloads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Opens or downloads a digital product's files for a signed-in customer who
 * bought it. The files sit on the private disk, so this is the only way to
 * them — anyone else gets a 404.
 */
class DigitalDownloadController extends Controller
{
    /** Save the file ("Download"). */
    public function download(Request $request, int $product, int $file): BinaryFileResponse
    {
        return $this->send($request, $product, $file, inline: false);
    }

    /** Open it in the browser — watch the video, read the PDF ("View"). */
    public function view(Request $request, int $product, int $file): BinaryFileResponse
    {
        return $this->send($request, $product, $file, inline: true);
    }

    private function send(Request $request, int $productId, int $fileId, bool $inline): BinaryFileResponse
    {
        $product = Product::findOrFail($productId);

        abort_unless(DigitalDownloads::canDownload($request->user(), $product), 404);

        /** @var ProductFile $file */
        $file = $product->files()->findOrFail($fileId);

        $disk = Storage::disk(DigitalDownloads::DISK);
        abort_unless($disk->exists($file->path), 404, 'File not found.');

        // BinaryFileResponse (not a stream) so a browser can seek inside a video.
        return response()->file($disk->path($file->path), array_filter([
            'Content-Type' => $file->mime,
            'Content-Disposition' => ($inline ? 'inline' : 'attachment').'; filename="'.addslashes($file->name).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]));
    }
}
