<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A client invite (PRD: home_anchor_invites). The invite token is the sign-in
 * link staff send a client; it expires 7 days after it is created.
 */
class Invite extends Model
{
    protected $table = 'home_anchor_invites';

    protected $fillable = [
        'org_id',
        'client_id',
        'email',
        'status',
        'token',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public static function createFor(Org $org, Client $client, string $email): Invite
    {
        return Invite::create([
            'org_id' => $org->id,
            'client_id' => $client->id,
            'email' => $email,
            'status' => 'pending',
            'token' => Str::random(24),
            'expires_at' => now()->addDays(7),
        ]);
    }

    public function isValid(): bool
    {
        return $this->status === 'pending' && $this->expires_at->gt(now());
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function org()
    {
        return $this->belongsTo(Org::class, 'org_id');
    }
}
