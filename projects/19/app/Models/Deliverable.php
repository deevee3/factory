<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deliverable extends Model
{
    protected $table = 'hookline_deliverables';

    protected $fillable = [
        'user_id',
        'title',
        'deliverable_type',
        'task_text',
        'deadline',
        'risk_level',
        'draft_text',
        'contact_email',
        'assigned_reviewer_id',
        'status',
        'paid_status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(Reviewer::class, 'assigned_reviewer_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class, 'deliverable_id');
    }

    public function incidents()
    {
        return $this->hasMany(Incident::class, 'deliverable_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'deliverable_id');
    }

    public function assignments()
    {
        return $this->hasMany(ReviewerAssignment::class, 'deliverable_id');
    }

    public function events()
    {
        return $this->hasMany(DeliverableEvent::class, 'deliverable_id')->orderBy('created_at');
    }

    /**
     * The human who is on the hook: the reviewer whose sign-off is on record.
     */
    public function signOff(): ?Review
    {
        return Review::where('deliverable_id', $this->id)
            ->where('status', 'signed_off')
            ->orderBy('signed_at', 'desc')
            ->first();
    }

    public function isPaid(): bool
    {
        return $this->paid_status === 'paid';
    }

    public function isSignedOff(): bool
    {
        return $this->status === 'signed_off';
    }

    /**
     * Owner, the assigned reviewer, and the factory admin can open a
     * deliverable. Nobody else.
     */
    public function canBeViewedBy(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->user_id === $user->id) {
            return true;
        }

        $reviewer = $user->reviewer;

        return $reviewer && $this->assigned_reviewer_id === $reviewer->id;
    }

    /**
     * Record a workflow change in the audit trail.
     */
    public function recordEvent(string $type, ?int $actorUserId = null, ?string $note = null): DeliverableEvent
    {
        return DeliverableEvent::create([
            'deliverable_id' => $this->id,
            'event_type' => $type,
            'actor_user_id' => $actorUserId,
            'note' => $note,
        ]);
    }
}
