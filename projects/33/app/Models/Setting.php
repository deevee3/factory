<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'toolrank_settings';

    // toolrank_settings is keyed by the config key itself (no id column), so
    // Eloquent must use it as the primary key or updates silently match nothing.
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'key',
        'value',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'updated_at' => 'datetime',
        ];
    }

    public static function set(string $key, string $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now()],
        );
    }

    public static function get(string $key, string $default = ''): string
    {
        $value = self::where('key', $key)->value('value');

        return $value === null ? $default : (string) $value;
    }
}
