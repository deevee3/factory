<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformFee extends Model
{
    protected $table = 'hangover_platform_fees';

    protected $fillable = [
        'platform',
        'fee',
    ];

    protected function casts(): array
    {
        return [
            'fee' => 'float',
        ];
    }

    /**
     * The stored fee for a platform. An unknown platform costs no extra fee
     * rather than inventing one.
     */
    public static function feeFor(string $platform): float
    {
        $fee = static::where('platform', $platform)->value('fee');

        return $fee === null ? 0.0 : (float) $fee;
    }
}
