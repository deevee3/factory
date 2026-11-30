<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Reminder extends Model
{
    protected $table = 'afterthought_reminders';

    protected $fillable = [
        'user_id',
        'suggestion_id',
        'due_at',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
        ];
    }

    /**
     * Create the reminder for an accepted suggestion, unless it already has one.
     * Reminders are a Pro feature (PRD: paying users receive reminder actions).
     */
    public static function forAcceptedSuggestion(Suggestion $suggestion): ?Reminder
    {
        if (Reminder::where('user_id', $suggestion->user_id)
            ->where('suggestion_id', $suggestion->id)
            ->exists()) {
            return null;
        }

        return Reminder::create([
            'user_id' => $suggestion->user_id,
            'suggestion_id' => $suggestion->id,
            'due_at' => Carbon::now()->addHours(4),
            'message' => $suggestion->title,
            'status' => 'scheduled',
        ]);
    }
}
