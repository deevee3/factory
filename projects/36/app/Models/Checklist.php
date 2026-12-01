<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checklist extends Model
{

    // The PRD's tables for this app carry created_at only, so
    // Eloquent's automatic updated_at is turned off here.
    public $timestamps = false;

    protected $table = 'second_act_checklists';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected $fillable = ['assessment_id', 'path_id', 'title'];

    public function path()
    {
        return $this->belongsTo(Path::class, 'path_id');
    }

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function items()
    {
        return $this->hasMany(ChecklistItem::class, 'checklist_id')->orderBy('due_day');
    }

    /**
     * Build the 30-day starter checklist for a path from the stored templates
     * in second_act_app_settings: one item per day, cycling skill, income
     * experiment, social connection, and health habit.
     */
    public static function generateFor(Assessment $assessment): self
    {
        $path = $assessment->path;
        $templates = AppSetting::json('checklist_templates', [])[$path->name] ?? [];

        $categories = ['skill', 'income_experiment', 'social_connection', 'health_habit'];
        $labels = [
            'skill' => 'Skill',
            'income_experiment' => 'Income experiment',
            'social_connection' => 'Social connection',
            'health_habit' => 'Health habit',
        ];

        $checklist = self::create([
            'assessment_id' => $assessment->id,
            'path_id' => $path->id,
            'title' => '30-day starter checklist — '.$path->name,
        ]);

        for ($day = 1; $day <= 30; $day++) {
            $category = $categories[($day - 1) % count($categories)];
            $base = $templates[$category] ?? 'Take one small step';

            ChecklistItem::create([
                'checklist_id' => $checklist->id,
                'category' => $category,
                'title' => $labels[$category].' (day '.$day.'): '.$base,
                'due_day' => $day,
                'status' => 'open',
            ]);
        }

        return $checklist;
    }

    public function progress(): array
    {
        $total = $this->items()->count();
        $done = $this->items()->where('status', 'done')->count();

        return [
            'total' => $total,
            'done' => $done,
            'percent' => $total > 0 ? (int) round($done / $total * 100) : 0,
            'next' => $this->items()->where('status', 'open')->orderBy('due_day')->first(),
        ];
    }
}
