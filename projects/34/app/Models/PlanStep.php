<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlanStep extends Model
{
    protected $table = 'ft_plan_steps';

    protected $fillable = [
        'plan_id',
        'item_id',
        'swap_text',
        'due_date',
        'status',
        'done_at',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'done_at' => 'datetime',
        ];
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
