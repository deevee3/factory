<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonthlyReminder extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_monthly_reminders';

    protected $fillable = ['user_id', 'month', 'due_date', 'status'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'due_date' => 'date',
        ];
    }

    /**
     * One reminder per subscriber per month: due on the 15th, marked done when
     * the check-in is submitted.
     */
    public static function ensure(int $userId, string $month): self
    {
        $reminder = self::where('user_id', $userId)->where('month', $month)->first();

        if ($reminder) {
            return $reminder;
        }

        return self::create([
            'user_id' => $userId,
            'month' => $month,
            'due_date' => $month.'-15',
            'status' => 'pending',
        ]);
    }
}
