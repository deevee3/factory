<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalendarEvent extends Model
{
    protected $table = 'afterthought_calendar_events';

    protected $fillable = [
        'user_id',
        'source_id',
        'title',
        'start_at',
        'end_at',
        'attendees',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
        ];
    }

    /**
     * Events whose start is inside the given window from now.
     */
    public function startingWithin(int $hours): bool
    {
        return $this->start_at->gt(now()) && $this->start_at->lte(now()->addHours($hours));
    }
}
