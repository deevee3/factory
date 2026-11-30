<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Export extends Model
{
    protected $table = 'afterthought_exports';

    protected $fillable = [
        'user_id',
        'file_name',
        'file_type',
        'rows_exported',
    ];
}
