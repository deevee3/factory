<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rule extends Model
{
    /**
     * The PRD's sample rule. Every new audit starts with it, so the
     * Ask me / Why did you use this? / Forget this loop works from the first
     * run. Free plans may edit this rule; custom rules need a paid plan.
     */
    public const SAMPLE = [
        'keyword' => 'vegetarian',
        'detail' => 'vegetarian',
        'reply_ask' => 'I can suggest vegetarian dinner ideas.',
        'reply_why' => 'I used "vegetarian" because the sample task contains the keyword "vegetarian".',
    ];

    protected $table = 'warmsignal_rules';

    protected $fillable = ['audit_id', 'keyword', 'detail', 'reply_ask', 'reply_why'];

    public function audit()
    {
        return $this->belongsTo(Audit::class, 'audit_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(Detail::class, 'rule_id');
    }
}
