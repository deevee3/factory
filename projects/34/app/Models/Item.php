<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    protected $table = 'ft_items';

    protected $fillable = [
        'name',
        'flags_json',
        'score',
        'concern_text',
        'safer_swap',
        'source_type',
    ];

    protected function casts(): array
    {
        return [
            'flags_json' => 'array',
            'score' => 'integer',
        ];
    }

    /**
     * The flags recorded for this item.
     */
    public function flags(): array
    {
        return $this->flags_json ?? [];
    }

    /**
     * PRD score bands: 0-1 low concern, 2-3 watch, 4+ swap now.
     */
    public function band(): string
    {
        return match (true) {
            $this->score >= 4 => 'swap',
            $this->score >= 2 => 'watch',
            default => 'low',
        };
    }

    /**
     * Free users see the sample items plus anything they added themselves;
     * paying users get the whole shipped database.
     */
    public static function visibleTo(User $user)
    {
        return $user->isPaid()
            ? self::query()
            : self::query()->whereIn('source_type', ['sample', 'user']);
    }
}
