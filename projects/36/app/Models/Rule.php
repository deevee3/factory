<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Rule extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_rules';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['condition', 'condition_label', 'path_id', 'priority'];

    public function path()
    {
        return $this->belongsTo(Path::class, 'path_id');
    }

    /**
     * Rules in the priority order the engine evaluates them in.
     */
    public static function ordered(): Collection
    {
        return self::orderBy('priority')->get();
    }
}
