<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleTask extends Model
{
    protected $table = 'warmsignal_tasks';

    protected $fillable = ['audit_id', 'task_text'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }
}
