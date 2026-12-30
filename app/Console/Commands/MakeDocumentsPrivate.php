<?php

namespace App\Console\Commands;

use App\Models\UserDocument;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** One-off: moves user documents uploaded to the public disk onto the private one. */
class MakeDocumentsPrivate extends Command
{
    protected $signature = 'documents:make-private';

    protected $description = 'Move user documents from the public disk to the private disk';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(UserDocument::DISK);
        $moved = 0;

        foreach ($public->allFiles('user-documents') as $path) {
            if (! $private->writeStream($path, $public->readStream($path))) {
                $this->error("Could not move {$path}");

                return self::FAILURE;
            }

            $public->delete($path);
            $moved++;
        }

        $this->info("Moved {$moved} document(s).");

        return self::SUCCESS;
    }
}
