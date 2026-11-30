<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\Member;
use App\Models\Post;
use App\Models\Reply;
use App\Models\Room;
use App\Models\RoomRule;
use App\Services\DatabaseStatus;
use App\Services\StripeBilling;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function __construct(private DatabaseStatus $db)
    {
    }

    /**
     * GET /join — the invite code form. The landing page's "Join demo room"
     * button opens this page with DEN-DEALS-2026 already filled in.
     */
    public function joinForm(Request $request): View
    {
        return view('rooms.join', [
            'code' => (string) $request->query('code', ''),
        ]);
    }

    /**
     * POST /join — validate the code against den_rooms_invites, then add the
     * signed-in user to den_rooms_members if the room is active.
     */
    public function join(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $code = trim($validated['code']);
        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('join', ['code' => $code]);
        }

        // Only codes that exist and have not expired open a room.
        $invite = Invite::where('code', $code)
            ->where(function ($query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->first();

        if (! $invite) {
            return redirect()->route('join', ['code' => $code])
                ->with('error', 'Invite code not found');
        }

        $room = Room::find($invite->room_id);

        if (! $room) {
            return redirect()->route('join', ['code' => $code])
                ->with('error', 'Invite code not found');
        }

        if ($room->status !== 'active') {
            return redirect()->route('join', ['code' => $code])
                ->with('error', 'Room is not active');
        }

        if ($room->isMember($user)) {
            return redirect()->route('join', ['code' => $code])
                ->with('error', 'You are already in this room');
        }

        // The host's max_members rule is enforced at the door.
        $maxMembers = (int) $room->rule('max_members', '50');

        if ($room->memberCount() >= $maxMembers) {
            return redirect()->route('join', ['code' => $code])
                ->with('error', 'Room is full: the host set a limit of '.$maxMembers.' members');
        }

        Member::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'member',
            'joined_at' => now(),
        ]);

        return redirect()->route('rooms.feed', $room)
            ->with('status', 'You are in '.$room->title.'.');
    }

    /**
     * GET /rooms/{room} — the room feed. Members only; nobody else can read a
     * room, and there is no public feed to browse.
     */
    public function feed(Request $request, Room $room): View|RedirectResponse
    {
        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('dashboard');
        }

        if (! $room->isMember($user)) {
            return redirect()->route('dashboard')
                ->with('error', 'You are not a member of this room. Rooms are invite-only.');
        }

        return view('rooms.feed', [
            'user' => $user,
            'room' => $room,
            'posts' => $room->posts,
            'invite' => $room->activeInvite(),
        ]);
    }

    /**
     * POST /rooms/{room}/posts — title and body are required; deal price and
     * deal link are optional text. Insert into den_rooms_posts.
     */
    public function storePost(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:2000'],
            'deal_price' => ['nullable', 'string', 'max:60'],
            'deal_link' => ['nullable', 'url', 'max:300'],
        ]);

        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('rooms.feed', $room);
        }

        if (! $room->isMember($user)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Only room members can post.');
        }

        if (! $room->canWrite()) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'This room is read-only: its subscription is '.$room->status.'.');
        }

        $hasDeal = ($validated['deal_price'] ?? '') !== '' || ($validated['deal_link'] ?? '') !== '';

        if ($hasDeal && ! $room->ruleIsTruthy('allow_deals', true)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Deals are not allowed in this room.');
        }

        Post::create([
            'room_id' => $room->id,
            'author_user_id' => $user->id,
            'title' => $validated['title'],
            'body' => $validated['body'],
            'deal_price' => $validated['deal_price'] ?? null,
            'deal_link' => $validated['deal_link'] ?? null,
            'created_at' => now(),
        ]);

        return redirect()->route('rooms.feed', $room)
            ->with('status', 'Post added to '.$room->title.'.');
    }

    /**
     * POST /posts/{post}/replies — body required; insert into den_rooms_replies.
     */
    public function storeReply(Request $request, Post $post): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $room = $post->room;

        if (! $this->databaseReady($request)) {
            return redirect()->route('rooms.feed', $post->room_id);
        }

        if (! $room || ! $room->isMember($user)) {
            return redirect()->route('dashboard')
                ->with('error', 'Only room members can reply.');
        }

        if (! $room->canWrite()) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'This room is read-only: its subscription is '.$room->status.'.');
        }

        if (! $room->ruleIsTruthy('reply_enabled', true)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Replies are not enabled in this room.');
        }

        Reply::create([
            'post_id' => $post->id,
            'author_user_id' => $user->id,
            'body' => $validated['body'],
            'created_at' => now(),
        ]);

        return redirect()->route('rooms.feed', $room)
            ->with('status', 'Reply added.');
    }

    /**
     * POST /rooms/{room}/leave — remove the signed-in user from den_rooms_members.
     */
    public function leave(Request $request, Room $room): RedirectResponse
    {
        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('dashboard');
        }

        if (! $room->isMember($user)) {
            return redirect()->route('dashboard')
                ->with('error', 'You are not in this room.');
        }

        $room->members()->where('user_id', $user->id)->delete();

        return redirect()->route('dashboard')
            ->with('status', 'You left '.$room->title.'.');
    }

    /**
     * POST /rooms/create — a subscribed host opens a new room. The room gets its
     * own invite code, its own rules, and its own billing row.
     */
    public function create(Request $request, StripeBilling $billing): RedirectResponse
    {
        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('dashboard');
        }

        if (! $billing->isPaidHost($user)) {
            return redirect()->route('billing')
                ->with('error', 'Creating a room needs an active Host room subscription ($9/mo). Subscribe first.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $room = Room::create([
            'host_user_id' => $user->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'invite_code' => Room::uniqueInviteCode(),
            // Set active on creation: the host already holds a paid subscription.
            'status' => 'active',
        ]);

        Invite::create([
            'room_id' => $room->id,
            'code' => $room->invite_code,
            'created_by_user_id' => $user->id,
            'expires_at' => null,
        ]);

        Member::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'role' => 'host',
            'joined_at' => now(),
        ]);

        Invite::create([
            'room_id' => $room->id,
            'code' => $room->invite_code,
            'expires_at' => null,
            'created_by_user_id' => $user->id,
            'created_at' => now(),
        ]);

        foreach ([
            'require_invite' => 'true',
            'allow_deals' => 'true',
            'max_members' => '50',
            'public_discovery' => 'false',
            'reply_enabled' => 'true',
        ] as $key => $value) {
            RoomRule::create([
                'room_id' => $room->id,
                'rule_key' => $key,
                'rule_value' => $value,
            ]);
        }

        return redirect()->route('rooms.settings', $room)
            ->with('status', 'Room created. Share the invite code '.$room->invite_code.'.');
    }

    /**
     * GET /rooms/{room}/settings — host only.
     */
    public function settings(Request $request, Room $room): View|RedirectResponse
    {
        $user = $request->user();

        if (! $this->databaseReady($request)) {
            return redirect()->route('dashboard');
        }

        if (! $room->isHost($user)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Room settings are open to the room host only.');
        }

        return view('rooms.settings', [
            'room' => $room,
            'invite' => $room->activeInvite(),
        ]);
    }

    /**
     * PUT /rooms/{room}/settings — title, description, invite code, max members,
     * allow deals. Writes den_rooms_rooms and den_rooms_rules.
     */
    public function updateSettings(Request $request, Room $room): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'invite_code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/'],
            'max_members' => ['required', 'integer', 'min:1', 'max:1000'],
            'allow_deals' => ['boolean'],
        ]);

        $user = $request->user();

        if (! $room->isHost($user)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Room settings are open to the room host only.');
        }

        $code = strtoupper(trim($validated['invite_code']));

        $room->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'invite_code' => $code,
        ]);

        // Keep the invite row in step with the room's current code.
        $invite = Invite::where('room_id', $room->id)->first();

        if ($invite) {
            $invite->update([
                'code' => $code,
                'created_by_user_id' => $user->id,
            ]);
        } else {
            Invite::create([
                'room_id' => $room->id,
                'code' => $code,
                'expires_at' => null,
                'created_by_user_id' => $user->id,
                'created_at' => now(),
            ]);
        }

        RoomRule::updateOrCreate(
            ['room_id' => $room->id, 'rule_key' => 'max_members'],
            ['rule_value' => (string) $validated['max_members']]
        );

        RoomRule::updateOrCreate(
            ['room_id' => $room->id, 'rule_key' => 'allow_deals'],
            ['rule_value' => $request->boolean('allow_deals') ? 'true' : 'false']
        );

        return redirect()->route('rooms.settings', $room)
            ->with('status', 'Room settings saved.');
    }

    /**
     * DELETE /rooms/{room} — soft delete the room and disable its invite codes.
     */
    public function destroyRoom(Request $request, Room $room): RedirectResponse
    {
        $user = $request->user();

        if (! $room->isHost($user)) {
            return redirect()->route('rooms.feed', $room)
                ->with('error', 'Only the room host can delete a room.');
        }

        // Disable invite links before the room goes away.
        Invite::where('room_id', $room->id)->update(['expires_at' => now()]);

        $room->delete();

        return redirect()->route('dashboard')
            ->with('status', 'Room deleted. Its invite codes no longer open anything.');
    }

    /**
     * Shared database guard: if the iMac database is not reachable, the app
     * still runs, but room pages report the problem and write nothing.
     */
    protected function databaseReady(Request $request): bool
    {
        if ($this->db->reachable()) {
            return true;
        }

        $request->session()->flash('error', 'The shared database is not reachable right now. Quiet Den is still running, but room data cannot be read or written — check the DB_* settings in .env.');

        return false;
    }
}
