<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
        /**
     * These tables record a single created_at (the PRD's data model), not
     * Laravel's created_at/updated_at pair.
     */
    public $timestamps = false;

    protected $table = 'spendgate_receipts';

    protected $casts = [
        'amount' => 'float',
        'issued_at' => 'datetime',
    ];

    protected $fillable = [
        'request_id',
        'receipt_number',
        'amount',
        'merchant',
        'purpose',
        'decision',
        'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'issued_at' => 'datetime',
        ];
    }
}
