<?php

namespace App\Services;

use App\Models\Rule;
use App\Models\SeedDatum;

/**
 * The rule tables from the PRD replace the static page's hard-coded keyword
 * maps: a deliverable is classified by keyword, and the liability statement
 * and incident behaviour come from the risk-level rule.
 */
class RuleMatcher
{
    /**
     * Classify a deliverable from its task text and draft text.
     *
     * Rules are read from hookline_rules (active, in seed order). The last
     * deliverable-type rule is the default ("anything else"), so a match is
     * always found.
     */
    public function deliverableType(string $taskText, string $draftText): string
    {
        $haystack = strtolower($taskText.' '.$draftText);

        foreach (Rule::deliverableTypeRules() as $rule) {
            foreach (array_map('trim', explode(',', (string) $rule->keyword)) as $keyword) {
                if ($keyword === '' || $keyword === 'anything else') {
                    continue;
                }

                if (str_contains($haystack, strtolower($keyword))) {
                    return $rule->deliverable_type;
                }
            }
        }

        // No keyword matched: fall back to the default rule in the table.
        $default = Rule::deliverableTypeRules()->last();

        return $default?->deliverable_type ?? 'Vendor contract draft';
    }

    /**
     * The liability rule for a risk level. Falls back to the "AI draft only"
     * rule when the risk level has no rule of its own.
     */
    public function liabilityRule(string $riskLevel): ?Rule
    {
        $rules = Rule::liabilityRules();

        foreach ($rules as $rule) {
            if (strcasecmp((string) $rule->keyword, $riskLevel) === 0) {
                return $rule;
            }
        }

        return $rules->first();
    }

    public function liabilityStatement(string $riskLevel): string
    {
        return (string) ($this->liabilityRule($riskLevel)->liability_statement ?? '');
    }

    public function incidentBehavior(string $riskLevel): string
    {
        return (string) ($this->liabilityRule($riskLevel)->incident_behavior ?? 'Incident form opens and saves incident to database');
    }

    /**
     * The human panel a risk level promises, e.g. "Maya Chen, Operations
     * Reviewer, Accountable".
     */
    public function humanPanel(string $riskLevel, ?string $reviewerName = null, ?string $reviewerRole = null): string
    {
        $name = $reviewerName ?? SeedDatum::value('Sample human name') ?? 'Maya Chen';
        $role = $reviewerRole ?? SeedDatum::value('Sample human role') ?? 'Operations Reviewer';

        return match ($riskLevel) {
            'human accountable' => $name.', '.$role.', Accountable',
            'human review' => $name.', '.$role.', Reviewed',
            default => 'No human sign-off',
        };
    }
}
