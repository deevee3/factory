<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PilotStatus extends Model
{
    protected $table = 'warmsignal_pilot_status';

    protected $fillable = ['audit_id', 'buyer_name', 'status', 'paid_amount', 'paid_at'];

    protected function casts(): array
    {
        return [
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
