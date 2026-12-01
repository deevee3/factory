<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conflict extends Model
{
    protected $table = 'tether_conflicts';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'couple_id',
        'issue_text',
        'partner_a_need',
        'partner_b_need',
        'next_step',
    ];
}
