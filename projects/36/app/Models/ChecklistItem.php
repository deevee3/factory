<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChecklistItem extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_checklist_items';

    protected $fillable = ['checklist_id', 'category', 'title', 'due_day', 'status', 'notes', 'completed_at'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'due_day' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function checklist()
    {
        return $this->belongsTo(Checklist::class, 'checklist_id');
    }
}
