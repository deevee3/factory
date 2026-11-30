<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliverableEvent extends Model
{
    protected $table = 'hookline_deliverable_events';

    protected $fillable = [
        'deliverable_id',
        'event_type',
        'actor_user_id',
        'note',
    ];

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class, 'deliverable_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
