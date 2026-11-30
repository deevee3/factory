<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantResponse extends Model
{
    protected $table = 'warmsignal_responses';

    protected $fillable = ['audit_id', 'task_id', 'detail_id', 'action', 'reply'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function task()
    {
        return $this->belongsTo(SampleTask::class, 'task_id');
    }

    public function detail()
    {
        return $this->belongsTo(Detail::class, 'detail_id');
    }
}
