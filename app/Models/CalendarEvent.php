<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A personal reminder on the admin Calendar. Private to its user_id.
 */
class CalendarEvent extends Model
{
    public const COLORS = ['emerald', 'blue', 'amber', 'rose', 'violet'];

    public const LEADS = [0, 5, 15, 30, 60];

    protected $fillable = ['user_id', 'title', 'notes', 'date', 'time', 'color', 'lead', 'done', 'notified'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'lead' => 'integer',
            'done' => 'boolean',
            'notified' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** The shape the Calendar screen works with. */
    public function toCalendar(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'notes' => (string) $this->notes,
            'date' => $this->date->format('Y-m-d'),
            'time' => (string) $this->time,
            'color' => $this->color,
            'lead' => $this->lead,
            'done' => $this->done,
            'notified' => $this->notified,
        ];
    }
}
