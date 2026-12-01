<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_app_settings';

    protected $fillable = ['key', 'value'];

    public static function value(string $key, ?string $default = null): ?string
    {
        $setting = self::where('key', $key)->first();

        return $setting ? $setting->value : $default;
    }

    public static function json(string $key, array $default = []): array
    {
        $value = self::value($key);

        if ($value === null) {
            return $default;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : $default;
    }

    /**
     * WorkOS emails allowed into the admin review queue (PRD role check).
     */
    public static function staffEmails(): array
    {
        return array_map('strtolower', array_filter(
            explode(',', (string) self::value('staff_emails', ''))
        ));
    }
}
