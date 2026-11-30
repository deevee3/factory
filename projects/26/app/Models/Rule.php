<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{
    public $timestamps = false;

    protected $table = 'am_rules';

    protected $fillable = ['word', 'type'];

    public function isBanned(): bool
    {
        return $this->type === 'banned';
    }
}
