<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Per-user category bias. Reactions accumulate here and the draw engine
 * reads them: saved and rejected categories weigh less, so the next draw
 * moves sideways rather than deeper.
 */
class CategoryState extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_user_category_states';

    protected $fillable = [
        'user_id',
        'category',
        'saved_count',
        'interesting_count',
        'not_for_me_count',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'saved_count' => 'integer',
            'interesting_count' => 'integer',
            'not_for_me_count' => 'integer',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Record one reaction for a category, creating the row when needed.
     */
    public static function record(int $userId, string $category, string $reaction): void
    {
        $column = match ($reaction) {
            Reaction::SAVE => 'saved_count',
            Reaction::INTERESTING => 'interesting_count',
            Reaction::NOT_FOR_ME => 'not_for_me_count',
            default => null,
        };

        if ($column === null) {
            return;
        }

        $state = self::firstOrCreate(
            ['user_id' => $userId, 'category' => $category],
            ['updated_at' => now()],
        );

        $state->{$column} = ($state->{$column} ?? 0) + 1;
        $state->updated_at = now();
        $state->save();
    }
}
