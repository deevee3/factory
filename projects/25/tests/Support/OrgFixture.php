<?php

namespace Tests\Support;

use App\Models\Client;
use App\Models\Org;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Small fixture helpers so the feature tests build the same org shapes the
 * app actually sees: an admin, staff, and a client attached to a client record.
 */
class OrgFixture
{
    public static function org(string $name = 'Second Housing Org'): Org
    {
        return Org::create([
            'name' => $name,
            'contact_email' => 'contact@example.invalid',
            'license_status' => 'trial',
        ]);
    }

    public static function user(Org $org, string $role): User
    {
        return User::create([
            'workos_user_id' => 'workos_'.Str::random(12),
            'org_id' => $org->id,
            'role' => $role,
            'name' => ucfirst($role).' '.Str::random(6),
            'email' => Str::lower(Str::random(10)).'@example.invalid',
        ]);
    }

    public static function admin(Org $org): User
    {
        return self::user($org, 'admin');
    }

    public static function staff(Org $org): User
    {
        return self::user($org, 'staff');
    }

    /**
     * A client account: a user whose role is client and whose client record
     * points back at them.
     */
    public static function clientUser(Org $org, string $name = 'Client'): array
    {
        $client = Client::create([
            'org_id' => $org->id,
            'display_name' => $name,
            'housing_situation' => 'Subdivision, month-to-month',
            'status' => 'active',
        ]);

        $user = self::user($org, 'client');

        $client->update(['user_id' => $user->id]);

        return [$user, $client];
    }
}
