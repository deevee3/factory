<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $table = 'tpf_webhook_events';

    protected $fillable = ['stripe_event_id', 'event_type', 'processed_at', 'payload_json'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }

    /**
     * Record an event; return false when Stripe already delivered it (PRD:
     * duplicate events are ignored).
     */
    public static function record(string $eventId, string $type, array $payload): bool
    {
        if (self::where('stripe_event_id', $eventId)->exists()) {
            return false;
        }

        self::create([
            'stripe_event_id' => $eventId,
            'event_type' => $type,
            'processed_at' => now(),
            'payload_json' => json_encode($payload),
        ]);

        return true;
    }
}
