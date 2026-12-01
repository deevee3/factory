<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionSettings extends Model
{
    protected $table = 'attention_repair_settings';

    protected $fillable = [
        'user_id',
        'default_content_type_id',
        'default_duration_minutes',
        'distraction_label_1',
        'distraction_label_2',
    ];

    protected function casts(): array
    {
        return [
            'default_content_type_id' => 'integer',
            'default_duration_minutes' => 'integer',
        ];
    }

    /**
     * Every signed-in user gets a preferences row; the column defaults are the
     * PRD's default distraction labels.
     */
    public static function forUser(User $user): self
    {
        return self::firstOrCreate(['user_id' => $user->id]);
    }

    public function defaultContentType(): ?ContentType
    {
        if ($this->default_content_type_id) {
            $type = ContentType::find($this->default_content_type_id);

            if ($type) {
                return $type;
            }
        }

        return ContentType::where('is_sample', true)->orderBy('id')->first();
    }

    /**
     * The distraction button labels the user set (PRD: settings affect future
     * sessions).
     */
    public function labelOne(): string
    {
        return $this->distraction_label_1 ?: 'I checked my phone';
    }

    public function labelTwo(): string
    {
        return $this->distraction_label_2 ?: 'I got distracted';
    }
}
