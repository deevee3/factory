<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'ownpack_rules';

    const UPDATED_AT = null;

    protected $fillable = ['rule_key', 'rule_value'];

    public function timestamp()
    {
        return $this->created_at;
    }

    /**
     * Read a rule from the shared database, falling back to the env default
     * seeded from config/ownpack.php.
     */
    public static function value(string $key, string $default = ''): string
    {
        $rule = static::where('rule_key', $key)->first();

        return $rule ? $rule->rule_value : $default;
    }
}
