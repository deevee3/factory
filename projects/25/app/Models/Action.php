<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The next action generated for an anchor (PRD: home_anchor_actions). It
 * always comes from a row in home_anchor_rules, recorded in source_rule_id.
 */
class Action extends Model
{
    protected $table = 'home_anchor_actions';

    protected $fillable = [
        'anchor_id',
        'action_text',
        'source_rule_id',
    ];

    public function rule()
    {
        return $this->belongsTo(Rule::class, 'source_rule_id');
    }
}
