<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiKey extends Model
{
        /**
     * These tables record a single created_at (the PRD's data model), not
     * Laravel's created_at/updated_at pair.
     */
    public $timestamps = false;

    protected $table = 'spendgate_api_keys';

    protected $fillable = [
        'team_id',
        'key_hash',
        'key_prefix',
        'created_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * Only the hash is stored, so verification is a hash comparison.
     */
    public function matches(string $rawKey): bool
    {
        return $this->revoked_at === null
            && hash_equals($this->key_hash, hash('sha256', $rawKey));
    }
}
