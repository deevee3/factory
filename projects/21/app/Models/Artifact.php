<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A human-made artifact on the marketplace: what it is, who made it, what
 * it costs, and the server-computed human-proof score and badge.
 */
class Artifact extends Model
{
    public const STATUS_LISTED = 'listed';
    public const STATUS_SOLD = 'sold';

    protected $table = 'human_artifacts_artifacts';

    protected $fillable = ['creator_id', 'title', 'description', 'price_cents', 'status'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class, 'creator_id');
    }

    public function signals(): HasMany
    {
        return $this->hasMany(Signal::class, 'artifact_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(Score::class, 'artifact_id');
    }

    /**
     * The score the pages show: the most recently computed one.
     */
    public function score(): ?Score
    {
        return $this->scores()->orderByDesc('computed_at')->orderByDesc('id')->first();
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'artifact_id');
    }

    /**
     * The account that filed this artifact, through its creator profile.
     */
    public function ownerUserId(): ?int
    {
        return $this->creator?->user_id;
    }

    public function priceDollars(): string
    {
        return '$'.number_format($this->price_cents / 100, 2);
    }

    /**
     * Everything a page needs to read as "the human proof of this object":
     * the artifact itself, its creator, and the stored evidence signals.
     */
    public function provenance(): array
    {
        return [
            'artifact' => $this,
            'creator' => $this->creator,
            'signals' => $this->signals,
            'score' => $this->score(),
        ];
    }
}
