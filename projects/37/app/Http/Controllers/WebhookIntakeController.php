<?php

namespace App\Http\Controllers;

use App\Models\WebhookToken;
use App\Services\ActionTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/*
 * POST /api/undo-ledger/actions — agent action intake for paid teams.
 * Authenticated by the team's webhook token (header `Authorization: Bearer
 * <token>` or a `token` field in the JSON body). The route is rate limited
 * (throttle:30,1) and is exempt from CSRF because the caller is a server,
 * not a browser form.
 */
class WebhookIntakeController
{
    public function __construct(private ActionTrail $trail)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $token = trim((string) (
            $request->hasHeader('Authorization')
                ? str_replace('Bearer ', '', $request->header('Authorization'))
                : $request->input('token', '')
        ));

        if ($token === '') {
            return response()->json(['error' => 'A webhook token is required. Send it as Authorization: Bearer <token> or in the JSON body.'], 401);
        }

        $webhookToken = WebhookToken::query()
            ->where('token', $token)
            ->where('status', 'active')
            ->first();

        if ($webhookToken === null) {
            return response()->json(['error' => 'That webhook token is not active. Generate one from the webhook settings page.'], 401);
        }

        $team = $webhookToken->team;

        if (! $team->isPaid()) {
            return response()->json(['error' => 'Webhook intake is a Team pilot feature. This team is on the free demo plan.'], 403);
        }

        /*
         * The intake caller is a server, not a browser form, so validation
         * errors are returned as JSON instead of redirecting.
         */
        $fields = [
            'action_type' => 64,
            'intent' => 255,
            'target' => 255,
            'expected_effect' => 255,
        ];

        $validated = [];
        $errors = [];

        foreach ($fields as $field => $max) {
            $value = trim((string) $request->input($field, ''));

            if ($value === '') {
                $errors[$field] = $field.' is required';
            } elseif (mb_strlen($value) > $max) {
                $errors[$field] = $field.' must be at most '.$max.' characters';
            } else {
                $validated[$field] = $value;
            }
        }

        if ($errors !== []) {
            return response()->json([
                'error' => 'The action payload is incomplete.',
                'fields' => $errors,
            ], 422);
        }

        $action = $this->trail->create($team, $validated, null, 'webhook');

        return response()->json([
            'id' => $action->id,
            'team' => $team->name,
            'action_type' => $action->action_type,
            'intent' => $action->intent,
            'target' => $action->target,
            'expected_effect' => $action->expected_effect,
            'status' => $action->status,
            'reversible' => $action->reversible,
            'undo_reason' => $action->undo_reason,
        ], 201);
    }
}
