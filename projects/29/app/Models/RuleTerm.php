<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RuleTerm extends Model
{
    protected $table = 'local_only_rule_terms';

    protected $fillable = ['term', 'rule_type'];

    public function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
