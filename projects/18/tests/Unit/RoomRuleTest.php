<?php

namespace Tests\Unit;

use App\Models\Invite;
use App\Models\Room;
use Tests\TestCase;

class RoomRuleTest extends TestCase
{
    public function test_rules_come_from_den_rooms_rules_and_fall_back_to_a_default(): void
    {
        $room = Room::first();

        $this->assertSame('50', $room->rule('max_members'));
        $this->assertSame('default', $room->rule('no_such_rule', 'default'));
        $this->assertTrue($room->ruleIsTruthy('require_invite'));
        $this->assertFalse($room->ruleIsTruthy('public_discovery'));
    }

    public function test_only_an_active_room_is_writable(): void
    {
        $room = Room::first();

        $this->assertTrue($room->canWrite());

        $room->update(['status' => 'past_due']);
        $this->assertFalse($room->canWrite());

        $room->update(['status' => 'inactive']);
        $this->assertFalse($room->canWrite());
    }

    public function test_an_invite_code_is_usable_until_it_expires(): void
    {
        $invite = Invite::first();
        $this->assertTrue($invite->isUsable());

        $invite->update(['expires_at' => now()->subMinute()]);
        $this->assertFalse($invite->isUsable());
    }

    public function test_generated_invite_codes_follow_the_den_code_shape(): void
    {
        $this->assertMatchesRegularExpression('/^DEN-[A-Z0-9]{6}$/', Room::uniqueInviteCode());
    }

    public function test_a_room_with_no_invite_row_has_no_active_invite(): void
    {
        $room = Room::create([
            'host_user_id' => null,
            'title' => 'No invites yet',
            'invite_code' => 'DEN-NOINV',
            'status' => 'active',
        ]);

        $this->assertNull($room->activeInvite());
    }
}
