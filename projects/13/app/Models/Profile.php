<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    protected $table = 'exit_ramp_profiles';

    protected $fillable = [
        'workos_user_id',
        'email',
        'name',
        'role',
        'plan_status',
    ];

    /**
     * Create or refresh the app-side profile for a signed-in WorkOS user.
     * The staff role comes from the reviewer list stored in
     * exit_ramp_settings (key staff_emails).
     */
    public static function syncForUser(User $user): Profile
    {
        $staffEmails = array_map(
            'strtolower',
            array_filter(array_map('trim', explode(',', Setting::value('staff_emails', ''))))
        );

        return Profile::updateOrCreate(
            ['workos_user_id' => $user->workos_id],
            [
                'email' => $user->email,
                'name' => $user->display_name,
                'role' => in_array(strtolower((string) $user->email), $staffEmails, true) ? 'staff' : 'user',
            ]
        );
    }
}
