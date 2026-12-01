<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleExpense extends Model
{
    protected $table = 'ownpath_sample_expenses';

    public $timestamps = false;

    protected $fillable = [
        'expense_name',
        'monthly_cost',
        'keyword',
        'equity_share',
        'estimated_equity',
        'ownership_score',
        'next_action',
    ];
}
