<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A client of the org (PRD: home_anchor_clients). Scoped to one org: staff
 * can only ever see and edit the clients their own org created.
 */
class Client extends Model
{
    protected $table = 'home_anchor_clients';

    protected $fillable = [
        'org_id',
        'user_id',
        'display_name',
        'housing_situation',
        'instability_notes',
        'desired_stability',
        'status',
    ];

    public function org()
    {
        return $this->belongsTo(Org::class, 'org_id');
    }

    public function anchors()
    {
        return $this->hasMany(Anchor::class, 'client_id')->orderBy('created_at', 'desc');
    }

    /**
     * The client's current anchor: the most recent one still active.
     */
    public function activeAnchor(): ?Anchor
    {
        return $this->anchors()->where('status', 'active')->first();
    }

    /**
     * Has this client completed anything? Staff report counts clients with at
     * least one completion event on any of their anchors.
     */
    public function hasCompleted(): bool
    {
        return CompletionEvent::whereIn('anchor_id', $this->anchors()->pluck('id'))->exists();
    }

    public function invites()
    {
        return $this->hasMany(Invite::class, 'client_id')->orderBy('created_at', 'desc');
    }

    /**
     * Client accounts are scoped to the org that created them: staff in the
     * same org may open them, the client themself may open their own record.
     * Another org's staff never gets through here.
     */
    public function canAccess(User $user): bool
    {
        return $user->org_id === $this->org_id
            && ($user->isStaff() || $user->id === $this->user_id);
    }

    public function isOrgStaff(User $user): bool
    {
        return $user->isStaff() && $user->org_id === $this->org_id;
    }

    /**
     * Every anchor this client has ever had, oldest first — the history view.
     */
    public function anchorHistory()
    {
        return $this->hasMany(Anchor::class, 'client_id')->orderBy('created_at');
    }
}
