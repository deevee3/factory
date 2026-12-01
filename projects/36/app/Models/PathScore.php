<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PathScore extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_path_scores';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['assessment_id', 'path_id', 'matched_rule_id', 'score', 'why'];

    public function path()
    {
        return $this->belongsTo(Path::class, 'path_id');
    }
}
