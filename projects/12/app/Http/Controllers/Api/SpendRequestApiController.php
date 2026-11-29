<?php

namespace App\Http\Controllers\Api;

use App\Models\ApiKey;
use App\Models\AuditEvent;
use App\Models\Team;
use App\Services\SpendRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * POST /api/spend-requests — the endpoint a platform team's agent calls with
 * an API key generated on the API keys page.
 *
 * Header: Authorization: Bearer <key>
 * Body:   amount, merchant, merchant_category, purpose, card_id, context
 *
 * Response: decision, score, approved_amount, receipt_id, fraud_flag_id,
 * remaining_budget. An invalid or revoked key is 401; over the plan spend
 * limit is 403. Both write an audit event.
 */
class SpendRequestApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $header = (string) $request->header('Authorization');

        if (! str_starts_with($header, 'Bearer ')) {
            AuditEvent::create([
                'team_id' => null,
                'actor' => 'api',
                'action' => 'api_request_rejected: missing Authorization: Bearer <key> header',
            ]);

            return new JsonResponse(['error' => 'Missing API key. Send Authorization: Bearer <key>.'], 401);
        }

        $rawKey = trim(substr($header, strlen('Bearer ')));
        $key = ApiKey::where('key_hash', hash('sha256', $rawKey))->whereNull('revoked_at')->first();

        if (! $key) {
            AuditEvent::create([
                'team_id' => null,
                'actor' => 'api',
                'action' => 'api_request_rejected: invalid or revoked API key',
            ]);

            return new JsonResponse(['error' => 'Invalid API key. Generate a key on the API keys page.'], 401);
        }

        $team = Team::find($key->team_id);

        if (! $team) {
            return new JsonResponse(['error' => 'That API key has no team.'], 401);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'merchant' => ['required', 'string', 'max:255'],
            'merchant_category' => ['nullable', 'string', 'max:100'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'context' => ['nullable', 'string', 'max:2000'],
            'card_id' => ['required', 'string', 'max:64'],
        ]);

        $result = (new SpendRequestService())->submit($team, $validated, 'api');

        if (! $result['ok']) {
            return new JsonResponse(['error' => $result['error']], $result['status']);
        }

        $spendRequest = $result['request'];
        $card = $team->cards()->where('card_id', $spendRequest->card_id)->first();

        return new JsonResponse([
            'decision' => $spendRequest->decision,
            'score' => $spendRequest->score,
            'approved_amount' => (float) $spendRequest->approved_amount,
            'receipt_id' => $spendRequest->receipt?->id,
            'fraud_flag_id' => $spendRequest->flags()->first()?->id,
            'remaining_budget' => (float) $card->remaining_budget,
        ]);
    }
}
