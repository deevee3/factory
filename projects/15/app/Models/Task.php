<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $table = 'afterthought_tasks';

    protected $fillable = [
        'user_id',
        'title',
        'due_at',
        'priority',
        'status',
        'source_id',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
        ];
    }
}
