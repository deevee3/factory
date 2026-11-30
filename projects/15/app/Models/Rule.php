<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'afterthought_rules';

    protected $fillable = [
        'user_id',
        'name',
        'signal',
        'score',
        'suggestion',
        'status_after_accept',
        'keyword_map',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'keyword_map' => 'array',
            'enabled' => 'boolean',
            'score' => 'integer',
        ];
    }

    public function scopeEnabled($query)
    {
        return $query->where('enabled', true);
    }
}
