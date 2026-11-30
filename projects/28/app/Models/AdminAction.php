<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAction extends Model
{
    protected $table = 'ownpack_admin_actions';

    const UPDATED_AT = null;

    protected $fillable = ['admin_user_id', 'action', 'target_id', 'note', 'created_at'];

    /**
     * Every admin change writes a row here — the audit page is built from
     * this table.
     */
    public static function record(User $admin, string $action, ?int $targetId = null, ?string $note = null): void
    {
        static::create([
            'admin_user_id' => $admin->id,
            'action' => $action,
            'target_id' => $targetId,
            'note' => $note,
        ]);
    }
}
