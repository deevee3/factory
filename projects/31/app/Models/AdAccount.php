<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdAccount extends Model
{
    protected $table = 'app_31_ad_accounts';

    protected $fillable = ['user_id', 'account_name', 'source', 'imported_at', 'status'];

    protected $casts = ['imported_at' => 'datetime'];

    public function creatives()
    {
        return $this->hasMany(AdCreative::class, 'ad_account_id');
    }
}
