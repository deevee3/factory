<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The action log: every accepted, edited, ignored, snoozed, imported and
 * reminder action the app takes, per the PRD.
 */
class Action extends Model
{
    protected $table = 'afterthought_actions';

    protected $fillable = [
        'user_id',
        'suggestion_id',
        'action_type',
        'payload',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public static function record(User $user, string $type, string $status, array $payload = [], ?int $suggestionId = null): Action
    {
        return Action::create([
            'user_id' => $user->id,
            'suggestion_id' => $suggestionId,
            'action_type' => $type,
            'status' => $status,
            'payload' => $payload,
        ]);
    }
}
