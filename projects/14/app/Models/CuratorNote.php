<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CuratorNote extends Model
{
    protected $table = 'recommender_curator_notes';

    protected $fillable = [
        'request_id',
        'curator_id',
        'note',
    ];

    public function request()
    {
        return $this->belongsTo(AskRequest::class, 'request_id');
    }

    public function curator()
    {
        return $this->belongsTo(Curator::class, 'curator_id');
    }
}
