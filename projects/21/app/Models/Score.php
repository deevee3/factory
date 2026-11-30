<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\HumanProofScore;

/**
 * The stored human-proof score and badge for an artifact, recomputed every
 * time the artifact or its signals change.
 */
class Score extends Model
{
    protected $table = 'human_artifacts_scores';

    protected $fillable = ['artifact_id', 'score', 'badge', 'computed_at'];

    public $timestamps = false;

    public function artifact(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }

    /**
     * Which badge style a page shows. Presentation only — the badge text and
     * score come from the stored rule computation.
     */
    public function badgeClass(): string
    {
        return match ($this->badge) {
            HumanProofScore::BADGE_PREMIUM => 'premium',
            HumanProofScore::BADGE_NEEDS_MORE => 'needs',
            default => 'none',
        };
    }
}
