<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An artifact purchase. Stripe drives the status: pending until the payment
 * intent succeeds, then paid, failed, or refunded. Orders outlive the
 * artifact they were for (artifact_id is set to NULL, not deleted).
 */
class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    protected $table = 'human_artifacts_orders';

    protected $fillable = [
        'artifact_id',
        'buyer_id',
        'amount_cents',
        'stripe_payment_intent_id',
        'status',
    ];

    public function artifact(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function certificate(): HasMany
    {
        return $this->hasMany(Certificate::class, 'order_id');
    }

    public function amountDollars(): string
    {
        return '$'.number_format($this->amount_cents / 100, 2);
    }

    /**
     * Write the certificate for a paid order from the stored artifact rows.
     * Called by the Stripe webhook when the payment intent succeeds; it is
     * idempotent, so a repeated webhook does not create a second certificate.
     */
    public function issueCertificate(): Certificate
    {
        $artifact = $this->artifact;
        $creator = $artifact?->creator;
        $score = $artifact?->score();

        $lines = [
            'Made by a person, on purpose, at a specific time and place.',
            '',
            'Artifact: '.($artifact?->title ?? 'withdrawn listing'),
            'Creator: '.($creator?->name ?? 'unconfirmed creator').($creator?->confirmed ? ' (confirmed)' : ' (pending confirmation)'),
            'Situation: '.($creator?->situation ?? 'not recorded'),
            '',
            'Proof on file:',
        ];

        foreach ($artifact?->signals ?? [] as $signal) {
            $lines[] = '- '.ucfirst(str_replace('_', ' ', $signal->signal_type)).': '.$signal->evidence_text;
        }

        $lines[] = '';
        $lines[] = 'Human-proof score: '.($score?->score ?? 0).' — '.($score?->badge ?? 'Not enough proof');
        $lines[] = 'Paid '.$this->amountDollars().' on '.$this->created_at->toDateString().' (Stripe payment '.($this->stripe_payment_intent_id ?? 'not recorded').').';

        return Certificate::firstOrCreate(
            ['order_id' => $this->id],
            [
                'artifact_id' => $artifact?->id,
                'title' => ($artifact?->title ?? 'Human-made artifact').' — Certificate of human making',
                'body' => implode("\n", $lines),
                'created_at' => now(),
            ],
        );
    }
}
