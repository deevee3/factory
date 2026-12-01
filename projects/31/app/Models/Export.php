<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Export extends Model
{
    protected $table = 'app_31_exports';

    protected $fillable = ['pack_id', 'user_id', 'format', 'file_name'];
}
