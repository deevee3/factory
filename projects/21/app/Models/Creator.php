<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A creator profile: who made the artifact and in what situation. The PRD's
 * "creator context" rule reads name + situation, and a seeded creator has no
 * WorkOS account yet (confirmed = false, the "pending confirmation" state).
 */
class Creator extends Model
{
    protected $table = 'human_artifacts_creators';

    protected $fillable = ['user_id', 'name', 'situation', 'confirmed'];

    protected $casts = ['confirmed' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(Artifact::class, 'creator_id');
    }
}
