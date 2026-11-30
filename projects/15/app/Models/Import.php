<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Import extends Model
{
    protected $table = 'afterthought_imports';

    protected $fillable = [
        'user_id',
        'file_name',
        'file_type',
        'source_type',
        'rows_imported',
        'status',
        'raw_content',
        'error',
    ];
}
