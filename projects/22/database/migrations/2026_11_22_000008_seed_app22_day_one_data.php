<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Day-one seed data, per the PRD: 10 public actions, 20 pack-only actions
     * (30 in the Cincinnati pack), the goal keyword map, the promo code, and
     * the Over-the-Rhine pilot listing.
     */
    public function up(): void
    {
        $now = Carbon::now();

        $public = [
            ['Over-the-Rhine', 'walk', 'Walk 10 minutes along Findlay Street and count three storefronts', 'timestamp', 'Findlay Market'],
            ['Walnut Hills', 'touch', 'Touch three objects at a neighborhood library and note their texture', 'note', 'Cincinnati Public Library Walnut Hills'],
            ['Hyde Park', 'make', 'Make a 10-minute sketch of a front porch', 'photo', 'Hyde Park fountain'],
            ['Clifton', 'repair', 'Repair or tighten one loose door handle at home', 'photo', 'Clifton Hardware'],
            ['Norwood', 'visit', 'Visit one local hardware store and ask for one tool recommendation', 'note', 'Norwood Hardware'],
            ['West End', 'observe', 'Observe one tree for 5 minutes and write its name if known', 'note', 'West End park'],
            ['Camp Washington', 'walk', 'Walk to a nearby mural and photograph it', 'photo', 'nearby mural'],
            ['Eden Park', 'touch', 'Touch three leaves from one tree and note their color', 'note', 'Eden Park'],
            ['Mount Adams', 'make', 'Fold a paper map of the neighborhood and mark one route', 'photo', 'Mount Adams overlook'],
            ['Covington', 'share', 'Share one physical object with a neighbor or coworker', 'note', 'Covington Main Street'],
        ];

        $pack = [
            ['Over-the-Rhine', 'walk', 'Walk the Findlay Market arcade and count the stalls you pass', 'timestamp', 'Findlay Market'],
            ['Over-the-Rhine', 'touch', 'Hold a brick wall on Walnut Street and note its temperature', 'note', 'Walnut Street'],
            ['Walnut Hills', 'walk', 'Walk the length of McMillan Street and count the cross streets', 'timestamp', 'McMillan Street'],
            ['Walnut Hills', 'make', 'Write a postcard to a neighbor from a Walnut Hills bench', 'photo', 'Walnut Hills bench'],
            ['Hyde Park', 'visit', 'Visit a Hyde Park bakery and ask what was baked today', 'note', 'Hyde Park bakery'],
            ['Hyde Park', 'observe', 'Watch one front porch for five minutes and write what you see', 'note', 'Hyde Park porch'],
            ['Clifton', 'repair', 'Stop a squeaky front door with a drop of oil', 'photo', 'Clifton Hardware'],
            ['Clifton', 'touch', 'Pick up three tools in a hardware store and name the heaviest', 'note', 'Clifton Hardware'],
            ['Norwood', 'walk', 'Walk one block of Norwood Avenue and count the trees', 'timestamp', 'Norwood Avenue'],
            ['Norwood', 'make', 'Fold a map of Norwood and mark the route you walked', 'photo', 'Norwood Library'],
            ['West End', 'visit', 'Visit the West End farmers market and buy one thing you can eat', 'photo', 'West End farmers market'],
            ['West End', 'observe', 'Stand still at one corner for five minutes and count the cars', 'note', 'West End corner'],
            ['Camp Washington', 'touch', 'Trace the outline of the Camp Washington mural on paper', 'photo', 'Camp Washington mural'],
            ['Eden Park', 'walk', 'Walk up Eden Park and read the plaque at the top', 'timestamp', 'Eden Park'],
            ['Mount Adams', 'make', 'Photograph a doorway you have never looked at closely', 'photo', 'Mount Adams doorway'],
            ['Covington', 'share', 'Bring a neighbor a cup of coffee from Covington Main Street', 'note', 'Covington Main Street'],
            ['Covington', 'visit', 'Check out one physical book at the Covington library', 'note', 'Covington Public Library'],
            ['Over-the-Rhine', 'share', "Leave a handmade note on a neighbor's door", 'photo', 'Over-the-Rhine stoop'],
            ['Hyde Park', 'repair', 'Tighten a loose stair railing at home', 'photo', 'Hyde Park rowhouse'],
            ['West End', 'observe', 'Sit on a bench and name three sounds you hear', 'note', 'West End bench'],
        ];

        foreach ($public as [$neighborhood, $goal, $text, $proof, $place]) {
            DB::table('app22_actions')->insert([
                'neighborhood' => $neighborhood,
                'goal_keyword' => $goal,
                'action_text' => $text,
                'proof_type' => $proof,
                'nearby_place' => $place,
                'is_seed' => true,
                'is_pack' => false,
                'created_at' => $now,
            ]);
        }

        foreach ($pack as [$neighborhood, $goal, $text, $proof, $place]) {
            DB::table('app22_actions')->insert([
                'neighborhood' => $neighborhood,
                'goal_keyword' => $goal,
                'action_text' => $text,
                'proof_type' => $proof,
                'nearby_place' => $place,
                'is_seed' => true,
                'is_pack' => true,
                'created_at' => $now,
            ]);
        }

        $goalMap = [
            'walk' => [1, 4, 7],
            'touch' => [2, 5, 8],
            'make' => [3, 9],
            'repair' => [4],
            'visit' => [5, 10],
            'observe' => [6],
            'share' => [10],
        ];

        foreach ($goalMap as $keyword => $actionIds) {
            DB::table('app22_goal_keywords')->insert([
                'keyword' => $keyword,
                'action_ids' => json_encode($actionIds),
                'created_at' => $now,
            ]);
        }

        DB::table('app22_promo_codes')->insert([
            'code' => 'CINCINNATI30',
            'pack_name' => '30-Action Cincinnati Pack',
            'active' => true,
            'created_at' => $now,
        ]);

        DB::table('app22_featured_listings')->insert([
            'business_name' => 'Over-the-Rhine Coffee House',
            'neighborhood' => 'Over-the-Rhine',
            'action_text' => 'Buy a cup of coffee at the Over-the-Rhine Coffee House and drink it standing, watching the street',
            'proof_type' => 'note',
            'nearby_place' => 'Findlay Market',
            'promo_code' => 'OTRCOFFEE',
            'start_date' => $now->toDateString(),
            'end_date' => $now->addDays(7)->toDateString(),
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('app22_actions')->delete();
        DB::table('app22_goal_keywords')->delete();
        DB::table('app22_promo_codes')->delete();
        DB::table('app22_featured_listings')->delete();
    }
};
