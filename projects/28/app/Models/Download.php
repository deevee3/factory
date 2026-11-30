<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Download extends Model
{
    protected $table = 'ownpack_downloads';

    const UPDATED_AT = null;

    protected $fillable = ['license_id', 'token', 'file_path', 'expires_at'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }

    public function license()
    {
        return $this->belongsTo(License::class, 'license_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
