<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'recommender_settings';

    public $timestamps = false;

    protected $fillable = [
        'app_name',
        'default_plan',
    ];

    public static function first(): ?Setting
    {
        return self::orderBy('id')->first();
    }
}
