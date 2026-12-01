<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Tool extends Model
{
    protected $table = 'toolrank_tools';

    protected $fillable = [
        'name',
        'slug',
        'intent_score',
        'conversion_score',
        'ease_score',
        'status',
    ];

    /**
     * The ranking rule from the PRD: total_score = intent + conversion + ease.
     * It is computed on save, so no page can show a stale total.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::saving(function (Tool $tool): void {
            // The slug is the tool's URL key; it is derived from the name so a
            // registry row can never be saved without one.
            // The slug is the tool's URL key, always derived from the name.
            $tool->slug = self::slugFor((string) $tool->name);

            $tool->total_score = (int) $tool->intent_score
                + (int) $tool->conversion_score
                + (int) $tool->ease_score;
        });
    }

    public static function ranked(): Collection
    {
        return self::orderBy('total_score', 'desc')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tool cards a visitor sees on the landing page: live tools only, ranked.
     */
    public static function publicCards(): Collection
    {
        return self::where('status', 'live')
            ->orderBy('total_score', 'desc')
            ->orderBy('id')
            ->get();
    }

    public static function slugFor(string $name): string
    {
        return Str::slug($name);
    }

    /**
     * Release 1 ships the calculator and the template pack. A registry row
     * for a tool that is not built yet has no page, so it renders as
     * "Planned" instead of a dead link.
     */
    public function targetUrl(): ?string
    {
        return match ($this->slug) {
            'freelancer-hourly-rate-calculator' => route('calculator'),
            'freelancer-project-pricing-template' => route('templates'),
            default => null,
        };
    }
}
