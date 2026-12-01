<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeedVersion extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_seed_versions';

    protected function casts(): array
    {
        return [
        ];
    }

    protected $fillable = ['seed_name', 'version', 'loaded_at'];
}
