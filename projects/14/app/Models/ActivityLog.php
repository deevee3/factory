<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $table = 'recommender_activity_log';

    protected $fillable = [
        'user_id',
        'action',
        'request_id',
    ];

    public static function record(?int $userId, string $action, ?int $requestId = null): void
    {
        self::create([
            'user_id' => $userId,
            'action' => $action,
            'request_id' => $requestId,
        ]);
    }
}
