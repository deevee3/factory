<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Keyword extends Model
{
    protected $table = 'tether_keywords';

    // created_at has a database default; there is no updated_at column.
    public $timestamps = false;

    protected $fillable = [
        'keyword',
        'risk_type',
    ];
}
