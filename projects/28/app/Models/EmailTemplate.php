<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailTemplate extends Model
{
    protected $table = 'ownpack_email_templates';

    const CREATED_AT = null;

    protected $fillable = ['template_key', 'subject', 'body', 'updated_at'];

    public static function for(string $key): ?EmailTemplate
    {
        return static::where('template_key', $key)->first();
    }
}
