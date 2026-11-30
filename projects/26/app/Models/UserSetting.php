<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    protected $table = 'am_user_settings';

    protected $fillable = ['user_id', 'contact_email', 'billing_status'];
}
