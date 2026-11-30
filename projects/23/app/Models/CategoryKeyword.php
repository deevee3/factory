<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CategoryKeyword extends Model
{
    protected $table = 'careloop_category_keywords';

    protected $fillable = [
        'category',
        'keyword',
    ];

    /**
     * The category whose keyword appears in the text, or null.
     */
    public static function categoryFor(string $text): ?string
    {
        $text = mb_strtolower($text);

        foreach (self::all() as $rule) {
            if (str_contains($text, mb_strtolower($rule->keyword))) {
                return $rule->category;
            }
        }

        return null;
    }
}
