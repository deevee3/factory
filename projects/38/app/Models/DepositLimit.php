<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DepositLimit extends Model
{
    protected $table = 'hangover_deposit_limits';

    public const STATUSES = ['due', 'set'];

    protected $fillable = [
        'user_id',
        'limit_amount',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'limit_amount' => 'float',
            'due_date' => 'date',
        ];
    }

    /**
     * A limit nobody has set yet whose due date has passed.
     */
    public function isOverdue(): bool
    {
        return $this->status === 'due' && $this->due_date->lt(now()->startOfDay());
    }
}
