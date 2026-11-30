<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AskRequest extends Model
{
    protected $table = 'recommender_requests';

    protected $fillable = [
        'user_id',
        'city',
        'occasion',
        'budget_band',
        'vibe',
        'dietary_need',
        'time_available',
        'status',
        'answered_at',
    ];

    protected function casts(): array
    {
        return [
            'answered_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pick()
    {
        return $this->hasOne(Pick::class, 'request_id');
    }

    public function ratings()
    {
        return $this->hasMany(Rating::class, 'request_id')->orderBy('created_at');
    }

    public function notes()
    {
        return $this->hasMany(CuratorNote::class, 'request_id')->orderBy('created_at');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isAnswered(): bool
    {
        return in_array($this->status, ['answered', 'rated'], true);
    }
}
