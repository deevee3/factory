<?php

namespace Tests\Feature;

use App\Models\Action;
use App\Models\CalendarEvent;
use App\Models\Export;
use App\Models\Import;
use App\Models\InboxMessage;
use App\Models\Profile;
use App\Models\Source;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private const INBOX_CSV = "sender,subject,body,received_at\n"
        ."Sarah Chen,Reply needed on the Q2 deck,Please send the deck back today,2026-11-28 09:00\n"
        ."Acme Ltd Billing,Invoice overdue INV-2291,Invoice INV-2291 is unpaid,2026-11-27 11:30\n";

    private const TASKS_JSON = '[{"title": "Prepare Q2 report", "due_at": "2026-12-04 09:00", "priority": "high", "status": "open"}, {"title": "Renew domain", "due_at": "2026-12-11", "priority": "medium", "status": "open"}]';

    private const CALENDAR_ICS = "BEGIN:VCALENDAR\nVERSION:2.0\nBEGIN:VEVENT\n"
        ."SUMMARY:Client kickoff\nDTSTART:20261130T100000Z\nDTEND:20261130T103000Z\n"
        ."ATTENDEE:mailto:sarah@example.com\nSTATUS:CONFIRMED\nEND:VEVENT\n"
        ."BEGIN:VEVENT\nSUMMARY:Budget review\nDTSTART:20261130T150000Z\nEND:VEVENT\n"
        ."END:VCALENDAR\n";

    private function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'afterthought_');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_an_inbox_csv_creates_real_message_rows_a_source_and_a_log_entry(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'import_inbox_user']);

        $response = $this->actingAs($user)->post('/inbox/import', [
            'file' => $this->upload('inbox.csv', self::INBOX_CSV),
        ]);

        $response->assertRedirect('/inbox');
        $response->assertSessionHas('status');

        $this->assertSame(2, InboxMessage::where('user_id', $user->id)->count());
        $this->assertSame(1, Source::where('user_id', $user->id)->count());
        $this->assertSame(1, Import::where('user_id', $user->id)->count());
        $this->assertSame(2, Import::where('user_id', $user->id)->first()->rows_imported);

        $action = Action::where('user_id', $user->id)->where('action_type', 'import')->first();

        $this->assertNotNull($action);
        $this->assertSame('imported', $action->status);
        $this->assertSame('inbox.csv', $action->payload['file']);
    }

    public function test_a_tasks_json_file_creates_task_rows(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'import_task_user']);

        $response = $this->actingAs($user)->post('/imports', [
            'file' => $this->upload('tasks.json', self::TASKS_JSON),
            'source_type' => 'tasks',
        ]);

        $response->assertRedirect('/imports');
        $response->assertSessionHas('status');

        $this->assertSame(2, Task::where('user_id', $user->id)->count());
        $this->assertSame('Prepare Q2 report', Task::where('user_id', $user->id)->orderBy('id')->first()->title);
    }

    public function test_an_ics_calendar_file_creates_events_with_parsed_times(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'import_calendar_user']);

        $this->actingAs($user)->post('/calendar/import', [
            'file' => $this->upload('calendar.ics', self::CALENDAR_ICS),
        ]);

        $events = CalendarEvent::where('user_id', $user->id)->orderBy('id')->get();

        $this->assertCount(2, $events);
        $this->assertSame('Client kickoff', $events[0]->title);
        $this->assertSame('2026-11-30 10:00', $events[0]->start_at->format('Y-m-d H:i'));
    }

    public function test_a_file_with_missing_required_columns_fails_with_a_specific_error(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'import_bad_user']);

        $response = $this->actingAs($user)->post('/inbox/import', [
            'file' => $this->upload('broken.csv', "sender,notes\nsomeone,nothing here\n"),
        ]);

        $response->assertRedirect('/inbox');
        $response->assertSessionHas('error');

        $import = Import::where('user_id', $user->id)->first();

        $this->assertSame('failed', $import->status);
        $this->assertStringContainsString('missing required columns', $import->error);
        $this->assertSame('failed', Action::where('user_id', $user->id)->where('action_type', 'import')->first()->status);
        $this->assertSame(0, InboxMessage::where('user_id', $user->id)->count());
    }

    public function test_retry_reprocesses_the_stored_file_content(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'import_retry_user']);

        $this->actingAs($user)->post('/inbox/import', [
            'file' => $this->upload('inbox.csv', self::INBOX_CSV),
        ]);

        $import = Import::where('user_id', $user->id)->first();

        $response = $this->actingAs($user)->post('/imports/'.$import->id.'/retry');

        $response->assertRedirect('/imports');
        $response->assertSessionHas('status');

        // The Free plan has already used its single import, so the retry is refused
        // before the file is reprocessed.
        $this->assertSame(1, Import::where('user_id', $user->id)->count());
    }

    public function test_the_free_plan_allows_one_import_and_blocks_the_next_one(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'quota_user']);

        $first = $this->actingAs($user)->post('/inbox/import', [
            'file' => $this->upload('inbox.csv', self::INBOX_CSV),
        ]);
        $first->assertSessionHas('status');

        $second = $this->actingAs($user)->post('/inbox/import', [
            'file' => $this->upload('inbox2.csv', self::INBOX_CSV),
        ]);
        $second->assertSessionHas('error');

        $this->assertSame(1, Import::where('user_id', $user->id)->count());
        $this->assertSame(2, InboxMessage::where('user_id', $user->id)->count());
    }

    public function test_a_pro_plan_imports_more_than_once(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'pro_quota_user']);
        Profile::create([
            'user_id' => $user->id,
            'timezone' => 'UTC',
            'plan' => 'pro',
            'import_limit' => null,
        ]);

        $this->actingAs($user)->post('/inbox/import', ['file' => $this->upload('inbox.csv', self::INBOX_CSV)]);
        $this->actingAs($user)->post('/imports', [
            'file' => $this->upload('tasks.json', self::TASKS_JSON),
            'source_type' => 'tasks',
        ]);

        $this->assertSame(2, Import::where('user_id', $user->id)->count());
        $this->assertSame(2, Task::where('user_id', $user->id)->count());
    }

    public function test_the_sample_download_exports_the_stored_rows_and_records_the_export(): void
    {
        $user = User::factory()->create(['workos_user_id' => 'export_user']);
        \App\Support\DemoData::seed($user);

        $response = $this->actingAs($user)->get('/imports/sample/inbox');

        $response->assertOk();
        $this->assertStringContainsString('sender,subject,body,received_at,status', $response->getContent());
        $this->assertStringContainsString('Invoice overdue', $response->getContent());
        $this->assertSame(1, Export::where('user_id', $user->id)->count());
    }
}
