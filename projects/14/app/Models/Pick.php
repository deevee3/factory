<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pick extends Model
{
    protected $table = 'recommender_picks';

    protected $fillable = [
        'request_id',
        'pick_name',
        'reason',
        'source_recommendation_id',
        'curator_id',
    ];

    public function request()
    {
        return $this->belongsTo(AskRequest::class, 'request_id');
    }

    public function sourceRecommendation()
    {
        return $this->belongsTo(Recommendation::class, 'source_recommendation_id');
    }

    public function curator()
    {
        return $this->belongsTo(Curator::class, 'curator_id');
    }
}
