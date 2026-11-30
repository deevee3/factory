<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserRole extends Model
{
    protected $table = 'ownpack_user_roles';

    const UPDATED_AT = null;

    protected $fillable = ['user_id', 'role', 'created_at'];

    public static function grant(User $user, string $role): void
    {
        static::firstOrCreate(['user_id' => $user->id, 'role' => $role]);
    }

    public static function hasRole(User $user, string $role): bool
    {
        return static::where('user_id', $user->id)->where('role', $role)->exists();
    }
}
