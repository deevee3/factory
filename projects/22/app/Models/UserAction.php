<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAction extends Model
{
    protected $table = 'app22_user_actions';

    protected $fillable = [
        'user_id',
        'action_id',
        'featured_listing_id',
        'status',
        'completed_at',
        'proof_type',
        'proof_note',
        'proof_photo_path',
        'timestamp',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'timestamp' => 'datetime',
        ];
    }

    public function action(): BelongsTo
    {
        return $this->belongsTo(Action::class, 'action_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(FeaturedListing::class, 'featured_listing_id');
    }

    /**
     * The text this row is about, whichever table it points at.
     */
    public function text(): string
    {
        return $this->action?->action_text ?? $this->listing?->action_text ?? '';
    }

    public function neighborhood(): ?string
    {
        return $this->action?->neighborhood ?? $this->listing?->neighborhood;
    }
}
