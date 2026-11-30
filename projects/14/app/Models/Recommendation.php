<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    protected $table = 'recommender_recommendations';

    protected $fillable = [
        'city',
        'occasion',
        'budget_band',
        'vibe',
        'dietary_need',
        'pick_name',
        'reason',
    ];

    /**
     * Sample picks for the landing page, straight from the curator's table.
     */
    public static function samples(int $limit = 6)
    {
        return self::orderBy('id')->limit($limit)->get();
    }

    /**
     * @return array<string>
     */
    public static function distinctCities(): array
    {
        return self::select('city')->distinct()->orderBy('city')->get()->pluck('city')->all();
    }

    /**
     * @return array<string>
     */
    public static function distinctOccasions(): array
    {
        return self::select('occasion')->distinct()->orderBy('occasion')->get()->pluck('occasion')->all();
    }

    /**
     * Rows matching every given field. Comparison is normalised so the
     * en-dash in a budget band and stray spacing never break a match.
     *
     * @param array<string> $fields
     */
    public static function matching(array $fields, AskRequest $ask)
    {
        return self::orderBy('id')->get()
            ->filter(function (Recommendation $row) use ($fields, $ask) {
                foreach ($fields as $field) {
                    if (self::normalize($row->$field) !== self::normalize((string) $ask->$field)) {
                        return false;
                    }
                }

                return true;
            })
            ->first();
    }

    public static function normalize(string $value): string
    {
        $value = str_replace(['–', '—'], '-', $value);
        $value = strtolower(trim($value));

        return preg_replace('/\s+/', ' ', $value) ?: '';
    }
}
