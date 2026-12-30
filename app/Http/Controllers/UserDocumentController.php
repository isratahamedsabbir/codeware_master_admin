<?php

namespace App\Http\Controllers;

use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A user's identity documents, for that user and for admins only. */
class UserDocumentController extends Controller
{
    public function show(Request $request, UserDocument $document): StreamedResponse
    {
        abort_unless($document->user_id === $request->user()->id || Gate::allows('access-admin-system'), 404);

        $disk = Storage::disk(UserDocument::DISK);
        abort_unless($disk->exists($document->file), 404);

        return $disk->response($document->file, $document->name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
