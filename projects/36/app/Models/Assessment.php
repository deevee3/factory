<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assessment extends Model
{
    protected $table = 'second_act_assessments';

    protected $fillable = [
        'user_id',
        'label',
        'is_sample',
        'age',
        'savings_band',
        'savings_display',
        'health_band',
        'skill_keyword',
        'desired_work_keyword',
        'retirement_age',
        'available_hours',
        'income_need',
        'social_connection_need',
        'risk_tolerance',
        'path_id',
        'matched_rule_label',
        'income_estimate',
    ];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'age' => 'integer',
            'health_band' => 'integer',
            'retirement_age' => 'integer',
            'available_hours' => 'integer',
            'income_need' => 'integer',
            'income_estimate' => 'integer',
        ];
    }

    public function path()
    {
        return $this->belongsTo(Path::class, 'path_id');
    }

    public function scores()
    {
        return $this->hasMany(PathScore::class, 'assessment_id');
    }

    public function checklist()
    {
        return $this->hasOne(Checklist::class, 'assessment_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'assessment_id');
    }

    /**
     * The most recent assessment belonging to a signed-in user.
     */
    public static function forUser(int $userId): ?self
    {
        return self::where('user_id', $userId)->latest('id')->first();
    }

    public static function samples(): array
    {
        return self::where('is_sample', true)->orderBy('id')->get()->all();
    }

    public function savingsDisplay(): string
    {
        return $this->savings_display ?? [
            'under_10k' => 'under $10k',
            '10k_to_50k' => '$10k-$50k',
            'over_50k' => 'over $50k',
        ][$this->savings_band] ?? $this->savings_band;
    }
}
