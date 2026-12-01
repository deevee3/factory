<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'tether_rules';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'condition_json',
        'action_type',
        'action_text',
        'priority',
    ];

    /**
     * Rules are ordered by priority, then by insertion order.
     */
    public static function ordered()
    {
        return self::orderBy('priority')->orderBy('id');
    }

    /**
     * The decoded condition, or an empty array when the JSON is unusable.
     */
    public function condition(): array
    {
        $decoded = json_decode((string) $this->condition_json, true);

        return is_array($decoded) ? $decoded : [];
    }
}
