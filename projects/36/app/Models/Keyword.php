<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_keywords';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['keyword', 'path_id', 'condition', 'condition_label'];

    /**
     * The stored keyword map — the vocabulary the assessment form offers.
     */
    public static function distinctKeywords(): array
    {
        return self::get()->pluck('keyword')->unique()->sort()->values()->all();
    }
}
