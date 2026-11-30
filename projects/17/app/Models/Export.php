<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Export extends Model
{
    protected $table = 'warmsignal_exports';

    protected $fillable = ['audit_id', 'user_id', 'format'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
