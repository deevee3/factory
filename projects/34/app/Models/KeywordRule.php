<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KeywordRule extends Model
{
    protected $table = 'ft_keyword_rules';

    protected $fillable = ['keyword', 'flag_name'];
}
