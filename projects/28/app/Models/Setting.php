<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $table = 'ownpack_settings';

    const CREATED_AT = null;

    protected $fillable = ['setting_key', 'setting_value', 'updated_at'];

    /**
     * App configuration kept in the shared database (Stripe product IDs,
     * download expiry, admin email). Env defaults from config/ownpack.php
     * are the fallback, so the app still runs before an admin touches
     * the settings page.
     */
    public static function value(string $key, string $default = ''): string
    {
        $setting = static::where('setting_key', $key)->first();

        return $setting && $setting->setting_value !== null && $setting->setting_value !== ''
            ? $setting->setting_value
            : $default;
    }

    public static function put(string $key, string $value): void
    {
        static::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
    }
}
