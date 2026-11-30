<?php

namespace App\Services;

use App\Models\Action;
use App\Models\FeaturedListing;
use App\Models\User;
use App\Models\UserAction;

/**
 * The PRD's next-action rule:
 *   1. A paid featured listing comes first while its dates are valid.
 *   2. If neighborhood and goal keyword match, the first uncompleted match.
 *   3. Otherwise the first uncompleted action.
 *   4. If everything is done, Action ID 1.
 *
 * The 20 pack-only actions are only visible once the user has unlocked
 * the Cincinnati pack with a valid promo code.
 */
class ActionSelector
{
    public function next(User $user, ?string $neighborhood = null, ?string $goal = null): ?array
    {
        $completed = UserAction::where('user_id', $user->id)
            ->where('status', 'completed')
            ->get();

        $completedActionIds = $completed->pluck('action_id')->filter()->all();
        $completedListingIds = $completed->pluck('featured_listing_id')->filter()->all();

        $featured = FeaturedListing::activeNow()
            ->whereNotIn('id', $completedListingIds)
            ->get()
            ->filter(fn (FeaturedListing $listing) => $neighborhood === null
                || $listing->neighborhood === $neighborhood);

        if ($featured->isNotEmpty()) {
            return self::fromListing($featured->first());
        }

        $query = Action::query();
        if (! $user->promo_unlocked) {
            $query->where('is_pack', false);
        }

        $actions = $query->orderBy('id')->get()
            ->reject(fn (Action $action) => in_array($action->id, $completedActionIds, true));

        $matches = $actions->filter(fn (Action $action) => ($neighborhood === null || $action->neighborhood === $neighborhood)
            && ($goal === null || $action->goal_keyword === $goal));

        if ($matches->isNotEmpty()) {
            return self::fromAction($matches->first());
        }

        if ($actions->isNotEmpty()) {
            return self::fromAction($actions->first());
        }

        // Everything is done: the PRD sends the user back to Action ID 1.
        $action = Action::find(1);

        return $action ? self::fromAction($action) : null;
    }

    private static function fromAction(Action $action): array
    {
        return [
            'source' => 'action',
            'id' => $action->id,
            'neighborhood' => $action->neighborhood,
            'goal_keyword' => $action->goal_keyword,
            'action_text' => $action->action_text,
            'proof_type' => $action->proof_type,
            'nearby_place' => $action->nearby_place,
            'business_name' => null,
        ];
    }

    private static function fromListing(FeaturedListing $listing): array
    {
        return [
            'source' => 'featured',
            'id' => $listing->id,
            'neighborhood' => $listing->neighborhood,
            'goal_keyword' => null,
            'action_text' => $listing->action_text,
            'proof_type' => $listing->proof_type,
            'nearby_place' => $listing->nearby_place,
            'business_name' => $listing->business_name,
        ];
    }
}
