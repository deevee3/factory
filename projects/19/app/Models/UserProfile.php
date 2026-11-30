<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserProfile extends Model
{
    protected $table = 'hookline_user_profiles';

    protected $fillable = [
        'user_id',
        'display_name',
        'company',
        'contact_email',
        'role',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
