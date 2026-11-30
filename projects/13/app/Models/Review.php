<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'exit_ramp_reviews';

    // The PRD data model gives these tables a created_at column only.
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'artifact_id',
        'order_id',
        'status',
        'scheduled_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function artifact()
    {
        return $this->belongsTo(Artifact::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The staff notes attached to this review. Named staffNotes() because
     * `notes` is already a column on the review row.
     */
    public function staffNotes()
    {
        return $this->hasMany(ReviewNote::class)->orderBy('created_at', 'desc');
    }

    /**
     * The queue the staff page shows: every review still in progress.
     */
    public static function queue()
    {
        return self::whereNotIn('status', ['complete'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public static function createFor(Artifact $artifact, Order $order): Review
    {
        return self::create([
            'user_id' => $artifact->user_id,
            'artifact_id' => $artifact->id,
            'order_id' => $order->id,
            'status' => 'pending',
        ]);
    }
}
