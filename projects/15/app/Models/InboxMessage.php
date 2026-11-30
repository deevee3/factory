<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InboxMessage extends Model
{
    protected $table = 'afterthought_inbox_messages';

    protected $fillable = [
        'user_id',
        'source_id',
        'sender',
        'subject',
        'body',
        'received_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }
}
