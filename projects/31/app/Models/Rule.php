<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    protected $table = 'app_31_rules';

    protected $fillable = ['rule_type', 'key', 'value'];
}
