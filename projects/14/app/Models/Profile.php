<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'recommender_profiles';

    protected $fillable = [
        'user_id',
        'taste_tags',
        'dietary_need',
        'budget_preference',
        'city',
    ];

    /**
     * Taste tags are stored as a plain comma-separated string.
     *
     * @return array<string>
     */
    public function tagList(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', (string) $this->taste_tags))
        ));
    }
}
