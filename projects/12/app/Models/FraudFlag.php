<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FraudFlag extends Model
{
        /**
     * These tables record a single created_at (the PRD's data model), not
     * Laravel's created_at/updated_at pair.
     */
    public $timestamps = false;

    protected $table = 'spendgate_fraud_flags';

    protected $fillable = [
        'request_id',
        'reason',
        'severity',
        'reviewed',
        'note',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The flagged spend request, used by the fraud flag list and export.
     */
    public function request()
    {
        return $this->belongsTo(SpendRequest::class, 'request_id');
    }
}
