<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Every export a Pilot user runs, logged in the shared database.
 */
class ExportLog extends Model
{
    public $timestamps = false;

    protected $table = 'serendipity_export_logs';

    protected $fillable = ['user_id', 'export_type', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
