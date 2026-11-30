<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'afterthought_profiles';

    protected $fillable = [
        'user_id',
        'timezone',
        'notification_preferences',
        'import_limit',
        'plan',
    ];

    protected function casts(): array
    {
        return [
            'notification_preferences' => 'array',
        ];
    }

    public function isPro(): bool
    {
        return $this->plan === 'pro';
    }

    /**
     * Free plan: one import. Pro: no cap (import_limit is null).
     */
    public function hasImportQuota(): bool
    {
        if ($this->isPro() || $this->import_limit === null) {
            return true;
        }

        return Import::where('user_id', $this->user_id)->count() < $this->import_limit;
    }
}
