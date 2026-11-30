<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    protected $table = 'warmsignal_audit_events';

    protected $fillable = ['audit_id', 'event_type', 'payload'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
