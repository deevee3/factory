<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdCreative extends Model
{
    protected $table = 'app_31_ad_creatives';

    protected $fillable = [
        'ad_account_id',
        'user_id',
        'winner_id',
        'product_angle',
        'hook',
        'body',
        'cta',
        'format',
        'active_days',
        'source_rule',
    ];

    /**
     * Seeded competitor winners have no user and no ad account. Imported
     * creatives belong to an ad account created by the importer.
     */
    public function isSeeded(): bool
    {
        return $this->user_id === null && $this->ad_account_id === null;
    }

    /**
     * Creatives this user can pick as a winner: their own imports plus the
     * seeded competitor winners that ship with the app.
     */
    public static function availableFor(User $user)
    {
        return static::where('user_id', $user->id)
            ->orWhereNull('user_id')
            ->orderBy('winner_id');
    }
}
