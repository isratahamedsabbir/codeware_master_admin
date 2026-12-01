<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The label a user pinned to one day of the admin Calendar.
 */
class CalendarBadge extends Model
{
    protected $fillable = ['user_id', 'date', 'label', 'emoji', 'color'];

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The shape the Calendar screen works with. */
    public function toCalendar(): array
    {
        return ['label' => $this->label, 'emoji' => (string) $this->emoji, 'color' => $this->color];
    }
}
