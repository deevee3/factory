<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Source extends Model
{
    protected $table = 'afterthought_sources';

    protected $fillable = [
        'user_id',
        'type',
        'name',
        'source_ref',
        'imported_at',
    ];

    protected function casts(): array
    {
        return [
            'imported_at' => 'datetime',
        ];
    }
}
