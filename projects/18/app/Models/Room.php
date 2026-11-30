<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Room extends Model
{
    use SoftDeletes;

    protected $table = 'den_rooms_rooms';

    protected $fillable = [
        'host_user_id',
        'title',
        'description',
        'invite_code',
        'status',
    ];

    /**
     * Statuses from the PRD: active (paid and writable), inactive (cancelled),
     * past_due (payment failed — read-only).
     */
    public const STATUSES = ['active', 'inactive', 'past_due'];

    public function members()
    {
        return $this->hasMany(Member::class, 'room_id');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'room_id')->orderBy('created_at', 'desc');
    }

    public function invites()
    {
        return $this->hasMany(Invite::class, 'room_id');
    }

    public function rules()
    {
        return $this->hasMany(RoomRule::class, 'room_id');
    }

    public function billing()
    {
        return $this->hasMany(BillingRecord::class, 'room_id');
    }

    public function isMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->exists();
    }

    public function isHost(User $user): bool
    {
        return $this->host_user_id === $user->id;
    }

    /**
     * A room only accepts posts and replies while its subscription is active.
     */
    public function canWrite(): bool
    {
        return $this->status === 'active';
    }

    public function memberCount(): int
    {
        return $this->members()->count();
    }

    /**
     * Room rule lookup (require_invite, allow_deals, max_members, ...).
     */
    public function rule(string $key, string $default = ''): string
    {
        $rule = $this->rules()->where('rule_key', $key)->first();

        return $rule ? $rule->rule_value : $default;
    }

    public function ruleIsTruthy(string $key, bool $default = true): bool
    {
        $value = $this->rule($key, $default ? 'true' : 'false');

        return in_array(strtolower($value), ['true', '1', 'yes'], true);
    }

    /**
     * Generate an invite code that is not used by any other room.
     */
    public static function uniqueInviteCode(): string
    {
        do {
            $code = 'DEN-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }

    /**
     * The invite code that currently works for this room: the room's own code,
     * backed by an unexpired row in den_rooms_invites.
     */
    public function activeInvite(): ?Invite
    {
        return $this->invites()
            ->where('code', $this->invite_code)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();
    }
}
