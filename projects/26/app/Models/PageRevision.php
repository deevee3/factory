<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageRevision extends Model
{
    public $timestamps = false;

    protected $table = 'am_page_revisions';

    protected $fillable = [
        'page_id', 'title', 'offer', 'audience', 'why', 'proof', 'cta', 'contact',
    ];
}
