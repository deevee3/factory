<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One piece of human-proof evidence for an artifact (the uneven line, the
 * time spent, the scarcity claim). The scoring rules read these.
 */
class Signal extends Model
{
    public const TYPES = [
        'visible_imperfection',
        'process_notes',
        'scarcity',
    ];

    /**
     * Which submit-form field feeds each signal type.
     */
    public const EVIDENCE_FIELDS = [
        'visible_imperfection' => 'imperfections',
        'process_notes' => 'process_notes',
        'scarcity' => 'scarcity',
    ];

    protected $table = 'human_artifacts_signals';

    protected $fillable = ['artifact_id', 'signal_type', 'evidence_text'];

    public $timestamps = false;

    public function artifact(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }
}
