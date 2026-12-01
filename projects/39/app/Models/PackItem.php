<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PackItem extends Model
{
    protected $table = 'attention_repair_pack_items';

    protected $fillable = [
        'title',
        'type',
        'day',
        'duration_minutes',
        'action',
        'instructions',
    ];

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'duration_minutes' => 'integer',
        ];
    }

    public static function inOrder(): array
    {
        return self::orderBy('day')->get()->all();
    }
}
