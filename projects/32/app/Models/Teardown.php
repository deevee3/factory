<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Teardown extends Model
{
    protected $table = 'app32_teardowns';

    protected $fillable = [
        'target_id',
        'trigger_type',
        'issue',
        'evidence',
        'why_it_matters',
        'fix',
        'estimated_impact',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }

    public function target(): BelongsTo
    {
        return $this->belongsTo(Target::class, 'target_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'teardown_id');
    }
}
