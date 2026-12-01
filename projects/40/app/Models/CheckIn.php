<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $table = 'tether_check_ins';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'couple_id',
        'partner',
        'day',
        'mood',
        'stress',
        'concern',
        'need',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'mood' => 'integer',
            'stress' => 'integer',
        ];
    }
}
