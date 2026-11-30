<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A reaction to a card: interesting, not_for_me, or save.
 */
class Reaction extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_reactions';

    protected $fillable = ['user_id', 'item_id', 'reaction', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public const INTERESTING = 'interesting';
    public const NOT_FOR_ME = 'not_for_me';
    public const SAVE = 'save';

    public static function allowed(): array
    {
        return [self::INTERESTING, self::NOT_FOR_ME, self::SAVE];
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
