<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Receipts, confirmations, and bill PDFs. Files are validated by MIME type
 * and written to storage/app/private — outside the public web path — and the
 * pointer row lands in hold_agent_documents.
 */
class DocumentStore
{
    public const ALLOWED_MIME = [
        'application/pdf' => 'pdf',
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'text/plain' => 'txt',
    ];

    public const ALLOWED_EXTENSIONS = ['pdf', 'png', 'jpg', 'jpeg', 'txt'];

    /**
     * Returns the stored document, or null when the file is rejected
     * (nothing is written to storage in that case). Both the extension and
     * the detected MIME type must be on the whitelist, so a renamed binary
     * cannot sneak in as a "receipt".
     */
    public function store(Task $task, UploadedFile|null $file, User $uploader): ?Document
    {
        if ($file === null) {
            return null;
        }

        $extension = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        $mime = (string) $file->getMimeType();

        if (! array_key_exists($mime, self::ALLOWED_MIME) || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            TaskEvent::record($task, $uploader, 'upload',
                'Upload rejected: '.$file->getClientOriginalName().' is a '.$mime.' file. HoldKeeper accepts PDF, PNG, JPG, and TXT.');

            return null;
        }

        $path = $task->id.'/'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'-'.Str::random(12).'.'.self::ALLOWED_MIME[$mime];

        Storage::disk('local')->put($path, $file->get());

        $document = Document::create([
            'task_id' => $task->id,
            'filename' => $file->getClientOriginalName(),
            'storage_path' => $path,
            'mime_type' => $mime,
            'uploaded_by' => $uploader->id,
        ]);

        TaskEvent::record($task, $uploader, 'upload', 'Uploaded '.$document->filename.'.');

        return $document;
    }

    /**
     * Who may read a document: the task owner, or staff working the task.
     */
    public function canRead(Document $document, User $user): bool
    {
        $task = $document->task;

        return $task !== null && (
            $task->user_id === $user->id ||
            $task->assigned_agent_id === $user->id ||
            $user->isAgent()
        );
    }
}
