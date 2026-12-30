<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDocument extends Model
{
    use HasFactory;

    /** Private disk: identity papers are only ever served through the documents.show route. */
    public const DISK = 'local';

    protected $fillable = ['user_id', 'name', 'file'];

    /** Relative, so it stays on the panel host the viewer is signed in to. */
    public function viewUrl(): string
    {
        return route('documents.show', $this, absolute: false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
