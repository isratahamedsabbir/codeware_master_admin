<?php

namespace App\Models;

use App\Support\DigitalDownloads;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One downloadable file (PDF, Word or video) of a digital product, stored on
 * the private disk. Reached only through DigitalDownloadController.
 */
class ProductFile extends Model
{
    protected $fillable = ['product_id', 'path', 'name', 'mime', 'size', 'sort_order'];

    protected $casts = [
        'size' => 'integer',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        // The file goes with its row (a product force-delete cascades the rows in
        // SQL and leaves the disk alone — acceptable for soft-deleted products).
        static::deleting(fn (ProductFile $file) => Storage::disk(DigitalDownloads::DISK)->delete($file->path));
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION));
    }

    public function isVideo(): bool
    {
        return in_array($this->extension(), DigitalDownloads::VIDEO_EXTENSIONS, true);
    }

    /** "Video", "PDF" or "Word" — the label shown next to the file. */
    public function kind(): string
    {
        return match (true) {
            $this->isVideo() => 'Video',
            $this->extension() === 'pdf' => 'PDF',
            default => 'Word',
        };
    }

    public function sizeLabel(): string
    {
        $bytes = $this->size;

        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1).' MB'
            : number_format(max($bytes, 1) / 1024, 0).' KB';
    }
}
