<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * An org resource clients see on their home page (PRD: home_anchor_org_resources).
 * The referral_path is an Org License feature: a pilot org's resources render
 * without it (checked in the view against the org's license status).
 */
class OrgResource extends Model
{
    protected $table = 'home_anchor_org_resources';

    protected $fillable = [
        'org_id',
        'title',
        'description',
        'url',
        'referral_path',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
