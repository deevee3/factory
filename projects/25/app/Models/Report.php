<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A generated pilot report (PRD: home_anchor_reports): metadata for the CSV
 * written from shared database records, not browser state.
 */
class Report extends Model
{
    protected $table = 'home_anchor_reports';

    protected $fillable = [
        'org_id',
        'report_name',
        'generated_at',
        'csv_path',
    ];

    protected function casts(): array
    {
        return [
            'generated_at' => 'datetime',
        ];
    }
}
