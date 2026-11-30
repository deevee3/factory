<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactClick extends Model
{
    public $timestamps = false;

    protected $table = 'am_contact_clicks';

    protected $fillable = ['page_id', 'clicked_at'];

    protected $casts = ['clicked_at' => 'datetime'];
}
