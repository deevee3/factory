<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ReviewSlot extends Model
{
    protected $table = 'toolrank_review_slots';

    public $timestamps = false;

    public const STATUS_OPEN = 'open';
    public const STATUS_BOOKED = 'booked';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'date',
        'time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Slots a freelancer can pick for the $126 rate review.
     */
    public static function open(): Collection
    {
        return self::where('status', self::STATUS_OPEN)
            ->orderBy('date')
            ->orderBy('time')
            ->get();
    }
}
