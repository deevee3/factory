<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaseStudy extends Model
{
    protected $table = 'app_31_case_studies';

    protected $fillable = ['pack_id', 'brand_name', 'render_path', 'pilot_status'];

    public function pack()
    {
        return $this->belongsTo(BriefPack::class, 'pack_id');
    }
}
