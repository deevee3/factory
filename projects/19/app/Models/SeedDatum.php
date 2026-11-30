<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeedDatum extends Model
{
    protected $table = 'hookline_seed_data';

    protected $fillable = [
        'field',
        'value',
    ];

    public static function value(string $field): ?string
    {
        return self::where('field', $field)->value('value');
    }
}
