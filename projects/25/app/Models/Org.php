<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * The org that licenses Hearthline (PRD: home_anchor_orgs). The buyer is the
 * housing org, not the client, so billing status lives here.
 */
class Org extends Model
{
    use HasFactory;

    protected $table = 'home_anchor_orgs';

    protected $fillable = [
        'name',
        'contact_email',
        'license_status',
        'stripe_customer_id',
        'branding_theme_json',
    ];

    protected function casts(): array
    {
        return [
            'branding_theme_json' => 'array',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'org_id');
    }

    public function clients()
    {
        return $this->hasMany(Client::class, 'org_id');
    }

    public function resources()
    {
        return $this->hasMany(OrgResource::class, 'org_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'org_id');
    }

    public function billingEvents()
    {
        return $this->hasMany(BillingEvent::class, 'org_id')->orderBy('created_at', 'desc');
    }

    public function themeSettings()
    {
        return $this->hasOne(ThemeSetting::class, 'org_id');
    }

    public function pilotLimit()
    {
        return $this->hasOne(PilotLimit::class, 'org_id');
    }

    /**
     * Paid features (CSV export, referral path, pilot report template, org
     * branding) are checked server-side against this, not hidden in the view.
     */
    public function isPaid(): bool
    {
        return $this->license_status === 'paid';
    }

    /**
     * How many clients this org may hold. A paid org is unlimited; a pilot
     * org uses its home_anchor_pilot_limits row (20 for the named buyer).
     */
    public function maxClients(): ?int
    {
        if ($this->isPaid()) {
            return null;
        }

        $limit = $this->pilotLimit;

        return $limit ? $limit->max_clients : 20;
    }

    /**
     * The PRD's sample anchor dataset, used when the org has no anchors yet.
     */
    public function sampleAnchor(): ?SeedData
    {
        return $this->seedData()->first();
    }

    public function seedData()
    {
        return $this->hasMany(SeedData::class, 'org_id');
    }
}
