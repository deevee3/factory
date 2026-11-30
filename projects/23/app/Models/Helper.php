<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Helper extends Model
{
    protected $table = 'careloop_helpers';

    protected $fillable = [
        'workspace_id',
        'name',
        'role',
        'email',
    ];

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_helper_id');
    }
}
