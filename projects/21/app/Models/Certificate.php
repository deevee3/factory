<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The "made by a person" certificate written when an artifact is paid for.
 * It is stored as text so it survives even if the artifact is later deleted.
 */
class Certificate extends Model
{
    protected $table = 'human_artifacts_certificates';

    protected $fillable = ['artifact_id', 'order_id', 'title', 'body'];

    public $timestamps = false;

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function artifact(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }
}
