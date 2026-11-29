<?php

namespace App\Services;

use App\Models\AuditEvent;
use App\Models\FraudFlag;
use App\Models\Receipt;
use App\Models\SpendRequest;
use App\Models\Team;

/**
 * Runs one spend request end to end: plan limit check, rule scoring, budget
 * update, receipt, fraud flag, and the audit trail. The web form and the
 * API endpoint both go through this single path, so a request scored by the
 * API behaves exactly like one submitted from the dashboard.
 */
class SpendRequestService
{
    /**
     * @return array{ok: bool, status: int, error?: string, redirect?: string, request?: SpendRequest}
     */
    public function submit(Team $team, array $data, string $actor): array
    {
        $card = $team->cards()
            ->where('card_id', $data['card_id'])
            ->where('status', 'active')
            ->first();

        if (! $card) {
            AuditEvent::create([
                'team_id' => $team->id,
                'actor' => $actor,
                'action' => 'spend_request_rejected: unknown or suspended card '.$data['card_id'],
            ]);

            return ['ok' => false, 'status' => 404, 'error' => 'No active card '.$data['card_id'].' for this team. Create it in Settings.'];
        }

        $amount = (float) $data['amount'];

        if ($team->plan === 'free' && SpendRequest::forTeamThisMonth($team)->count() >= 10) {
            AuditEvent::create([
                'team_id' => $team->id,
                'actor' => $actor,
                'action' => 'spend_request_rejected: free plan request limit reached',
            ]);

            return [
                'ok' => false,
                'status' => 403,
                'error' => 'The Free plan allows 10 spend requests per month. Upgrade to submit more.',
                'redirect' => 'billing',
            ];
        }

        $spentThisMonth = (float) SpendRequest::forTeamThisMonth($team)->sum('approved_amount');
        $limit = $team->monthlyLimit();

        if ($spentThisMonth + $amount > $limit) {
            AuditEvent::create([
                'team_id' => $team->id,
                'actor' => $actor,
                'action' => 'spend_request_rejected: over plan limit of $'.$limit.' for plan '.$team->plan,
            ]);

            return [
                'ok' => false,
                'status' => 403,
                'error' => 'Over the plan spend limit: $'.number_format($limit).' per month for the '.ucfirst($team->plan).' plan. Upgrade the plan to spend more.',
                'redirect' => 'billing',
            ];
        }

        $result = (new RuleEngine($team))->evaluate(
            $card,
            $amount,
            $data['merchant'],
            $data['merchant_category'] ?? null,
        );

        $request = SpendRequest::create([
            'team_id' => $team->id,
            'card_id' => $card->card_id,
            'amount' => $amount,
            'merchant' => $data['merchant'],
            'merchant_category' => $data['merchant_category'] ?? null,
            'purpose' => $data['purpose'] ?? null,
            'context' => $data['context'] ?? null,
            'decision' => $result['decision'],
            'score' => $result['score'],
            'approved_amount' => $result['approved_amount'],
            'status' => $status = match ($result['decision']) {
                'approve' => 'approved',
                'limit' => 'limited',
                default => 'denied',
            },
        ]);

        if ($result['approved_amount'] > 0) {
            $card->update(['remaining_budget' => (float) $card->remaining_budget - $result['approved_amount']]);

            Receipt::create([
                'request_id' => $request->id,
                'receipt_number' => 'R-'.now()->format('Y').'-'.str_pad((string) $request->id, 4, '0', STR_PAD_LEFT),
                'amount' => $result['approved_amount'],
                'merchant' => $data['merchant'],
                'purpose' => $data['purpose'] ?? null,
                'decision' => $result['decision'],
                'issued_at' => now(),
            ]);
        }

        if ($result['decision'] === 'deny' && $result['score'] >= 80) {
            FraudFlag::create([
                'request_id' => $request->id,
                'reason' => implode(', ', $result['reasons']) ?: 'score '.$result['score'] >= 80,
                'severity' => (new RuleEngine($team))->flagSeverity($result['reasons']),
                'reviewed' => false,
                'created_at' => now(),
            ]);
        }

        AuditEvent::create([
            'team_id' => $team->id,
            'actor' => $actor,
            'action' => 'request.'.$status.': $'.$amount.' to '.$data['merchant'].' (score '.$result['score'].')',
            'request_id' => $request->id,
        ]);

        return ['ok' => true, 'status' => 200, 'request' => $request];
    }
}
