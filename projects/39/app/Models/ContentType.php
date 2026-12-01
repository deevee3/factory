<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentType extends Model
{
    protected $table = 'attention_repair_content_types';

    protected $fillable = [
        'name',
        'default_duration_minutes',
        'is_sample',
    ];

    protected function casts(): array
    {
        return [
            'default_duration_minutes' => 'integer',
            'is_sample' => 'boolean',
        ];
    }

    /**
     * Sample types (seeded by the migration) plus anything this app's users
     * defined themselves.
     */
    public static function list(): array
    {
        return self::orderBy('is_sample', 'desc')->orderBy('name')->get()->all();
    }
}
