<?php

namespace App\Services;

use App\Models\Check;
use App\Models\Rule;
use App\Models\Target;
use Illuminate\Support\Facades\Http;

/**
 * The trigger engine from the PRD: fetch a target URL with Laravel's HTTP
 * client, apply the stored rule for that trigger type, and store the evidence
 * in app32_checks. No hardcoded page text — every rule, keyword and missing
 * signal comes from the app32_rules rows.
 */
class TriggerCheck
{
    /**
     * Run the rule for one target and return the check row it produced.
     */
    public function run(Target $target): Check
    {
        $rule = Rule::activeFor($target->trigger_type);

        if (! $rule) {
            return $this->record($target, 'rule_inactive',
                "No active rule for trigger type '{$target->trigger_type}'. Nothing was checked.", 0);
        }

        if ($target->trigger_type === 'missing_mobile_cta') {
            // PRD: Missing mobile CTA is a manual evidence trigger. Maya adds
            // the evidence text and the app stores it.
            $note = trim((string) $target->evidence_note);

            return $note === ''
                ? $this->record($target, 'no_trigger',
                    'Manual trigger: add evidence text describing what is (or is not) above the fold on the mobile view.', 0)
                : $this->record($target, 'triggered', 'Manual evidence: '.$note, $rule->severity);
        }

        try {
            $response = Http::timeout(10)->get($target->url);
        } catch (\Throwable $e) {
            return $this->record($target, 'fetch_failed',
                "GET {$target->url} failed: {$e->getMessage()}", 0);
        }

        return $target->trigger_type === 'broken_link'
            ? $this->evaluateBrokenLink($target, $rule, $response->status())
            : $this->evaluateBrokenCheckout($target, $rule, $response->status(), (string) $response->body());
    }

    /**
     * Run checks for every active target whose owner is on a paid plan — the
     * scheduled half of the PRD's "Laravel scheduler runs checks every 15
     * minutes for active targets".
     */
    public function runScheduled(): int
    {
        $targets = Target::whereNotIn('status', ['paused', 'archived'])
            ->whereHas('user', function ($query) {
                $query->whereHas('planState', function ($plan) {
                    $plan->where('status', 'active');
                });
            })
            ->get();

        foreach ($targets as $target) {
            $this->run($target);
        }

        return count($targets);
    }

    /**
     * Broken checkout page: the page contains "continue to payment" but none
     * of the missing signals (shipping cost / shipping options) before it.
     */
    private function evaluateBrokenCheckout(Target $target, Rule $rule, int $status, string $body): Check
    {
        $page = strtolower($body);
        $button = strtolower($rule->keywords[0] ?? 'continue to payment');
        $position = strpos($page, $button);

        if ($position === false) {
            return $this->record($target, 'no_trigger',
                "GET {$target->url} -> HTTP {$status}. The page does not contain '{$button}', so the checkout rule cannot fire.", 0);
        }

        $before = substr($page, 0, $position);
        $signals = array_filter($rule->missing_signals);

        foreach ($signals as $signal) {
            if (str_contains($before, strtolower($signal))) {
                return $this->record($target, 'no_trigger',
                    "GET {$target->url} -> HTTP {$status}. '{$button}' is preceded by '{$signal}' — shipping is shown before the payment button.", 0);
            }
        }

        return $this->record($target, 'triggered',
            "GET {$target->url} -> HTTP {$status}. '{$button}' appears at character {$position} and none of ".
            implode(', ', $signals)." appears before it.", $rule->severity);
    }

    /**
     * Broken link: the fetched URL answers 404.
     */
    private function evaluateBrokenLink(Target $target, Rule $rule, int $status): Check
    {
        return $status === 404
            ? $this->record($target, 'triggered',
                "GET {$target->url} -> HTTP 404. The destination page is gone.", $rule->severity)
            : $this->record($target, 'no_trigger',
                "GET {$target->url} -> HTTP {$status}. The link resolves, so the broken-link rule did not fire.", 0);
    }

    /**
     * Store the check and move the target's status along.
     */
    private function record(Target $target, string $status, string $evidence, int $severity): Check
    {
        $check = Check::create([
            'target_id' => $target->id,
            'trigger_type' => $target->trigger_type,
            'status' => $status,
            'evidence_text' => $evidence,
            'severity' => $severity,
            'checked_at' => now(),
        ]);

        $target->update([
            'last_checked_at' => now(),
            'status' => $status === 'triggered' ? 'trigger_found' : 'checked',
        ]);

        return $check;
    }
}
