<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Suggestion extends Model
{
    protected $table = 'afterthought_suggestions';

    protected $fillable = [
        'user_id',
        'rule_id',
        'signal',
        'score',
        'title',
        'body',
        'status',
        'accepted_at',
        'snoozed_until',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'accepted_at' => 'datetime',
            'snoozed_until' => 'datetime',
        ];
    }

    public function rule()
    {
        return $this->belongsTo(Rule::class, 'rule_id');
    }

    public function actions()
    {
        return $this->hasMany(Action::class, 'suggestion_id');
    }

    public function reminders()
    {
        return $this->hasMany(Reminder::class, 'suggestion_id');
    }

    /**
     * A suggestion is "today's" work if it is still open or snoozed to now.
     */
    public function isOpen(): bool
    {
        return $this->status === 'open'
            || ($this->status === 'snoozed' && $this->snoozed_until && $this->snoozed_until->lte(now()));
    }
}
