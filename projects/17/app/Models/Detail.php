<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Detail extends Model
{
    protected $table = 'warmsignal_details';

    protected $fillable = ['audit_id', 'rule_id', 'detail', 'active'];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
        ];
    }

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function rule()
    {
        return $this->belongsTo(Rule::class, 'rule_id');
    }

    public function forgets()
    {
        return $this->hasMany(ForgetEvent::class, 'detail_id')->latest('forgotten_at');
    }
}
