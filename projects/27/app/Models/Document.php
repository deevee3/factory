<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * hold_agent_documents — receipts, confirmations, and bill PDFs. Files live
 * on the PHP host (storage/app/private); this row is the pointer, and the
 * download route checks task ownership before serving the file.
 */
class Document extends Model
{
    protected $table = 'hold_agent_documents';

    protected $fillable = [
        'task_id',
        'filename',
        'storage_path',
        'mime_type',
        'uploaded_by',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
