<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One anchor a client chose (PRD: home_anchor_anchors). Saving an anchor
 * archives the client's previous active anchor, so history is never lost, and
 * generates a next action from the stored rule table.
 */
class Anchor extends Model
{
    protected $table = 'home_anchor_anchors';

    protected $fillable = [
        'client_id',
        'anchor_text',
        'anchor_keyword',
        'status',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function actions()
    {
        return $this->hasMany(Action::class, 'anchor_id')->orderBy('created_at', 'desc');
    }

    public function completionEvents()
    {
        return $this->hasMany(CompletionEvent::class, 'anchor_id')->orderBy('completed_at', 'desc');
    }

    /**
     * The next action this anchor points to: the newest action generated from
     * the rule table when the anchor was saved.
     */
    public function nextAction(): ?Action
    {
        return $this->actions()->first();
    }

    public function isCompleted(): bool
    {
        return $this->completionEvents()->exists();
    }

    /**
     * Save an anchor and apply the rule table to generate its next action.
     */
    public static function record(Client $client, string $text, ?string $keyword): Anchor
    {
        foreach ($client->anchors()->where('status', 'active')->get() as $previous) {
            $previous->update(['status' => 'archived']);
        }

        $anchor = Anchor::create([
            'client_id' => $client->id,
            'anchor_text' => $text,
            'anchor_keyword' => $keyword,
            'status' => 'active',
        ]);

        $rule = Rule::matching($keyword);

        Action::create([
            'anchor_id' => $anchor->id,
            'action_text' => $rule->next_action,
            'source_rule_id' => $rule->id,
        ]);

        return $anchor;
    }
}
