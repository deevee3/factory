<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForgetEvent extends Model
{
    protected $table = 'warmsignal_forgets';

    protected $fillable = ['audit_id', 'detail_id', 'forgotten_at'];

    protected function casts(): array
    {
        return [
            'forgotten_at' => 'datetime',
        ];
    }

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function detail()
    {
        return $this->belongsTo(Detail::class, 'detail_id');
    }
}
