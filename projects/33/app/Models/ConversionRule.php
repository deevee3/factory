<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConversionRule extends Model
{
    protected $table = 'toolrank_conversion_rules';

    public $timestamps = false;

    protected $fillable = [
        'condition',
        'cta_text',
        'price',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * The one active CTA for a condition. A valid calculator result gets
     * exactly one CTA; an invalid result matches no rule and shows none.
     */
    public static function forCondition(string $condition): ?ConversionRule
    {
        return self::where('active', true)
            ->where('condition', $condition)
            ->first();
    }
}
