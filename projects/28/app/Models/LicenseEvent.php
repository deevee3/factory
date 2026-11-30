<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseEvent extends Model
{
    protected $table = 'ownpack_license_events';

    const UPDATED_AT = null;

    protected $fillable = ['license_id', 'event_type', 'actor_user_id', 'created_at'];

    public function license()
    {
        return $this->belongsTo(License::class, 'license_id');
    }

    public static function record(License $license, string $eventType, ?int $actorUserId = null): void
    {
        static::create([
            'license_id' => $license->id,
            'event_type' => $eventType,
            'actor_user_id' => $actorUserId,
        ]);
    }
}
