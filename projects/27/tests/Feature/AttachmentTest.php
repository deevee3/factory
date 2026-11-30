<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Task;
use App\Models\TaskEvent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentTest extends TestCase
{
    private function file(string $name, string $mime, string $contents = 'Receipt body'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'holdkeeper');
        file_put_contents($path, $contents);

        return new UploadedFile($path, $name, $mime, null, true);
    }

    private function task(User $owner, User|null $agent): Task
    {
        return Task::create([
            'user_id' => $owner->id,
            'title' => 'Dispute the medical bill',
            'category' => 'medical',
            'provider' => 'HealthFirst',
            'phone_number' => '555-0170',
            'status' => 'queued',
            'assigned_agent_id' => $agent?->id,
        ]);
    }

    public function test_a_receipt_is_stored_outside_the_public_web_path_and_listed(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_owner']);
        $task = $this->task($owner, null);

        $response = $this->actingAs($owner)->post('/attachments', [
            'task_id' => $task->id,
            'document' => $this->file('bill.pdf', 'application/pdf', '%PDF-1.4 receipt'),
        ]);

        $response->assertRedirect('/attachments');

        $document = Document::first();
        $this->assertNotNull($document);
        // The file lives on the private disk (storage/app/private), never in
        // the public web path.
        $this->assertTrue(Storage::disk('local')->exists($document->storage_path));
        $this->assertFalse(Storage::disk('public')->exists($document->storage_path));
        $this->assertStringContainsString('bill', $document->filename);

        $page = $this->actingAs($owner)->get('/attachments');
        $page->assertOk();
        $page->assertSee('bill.pdf');
    }

    public function test_an_unsupported_file_type_is_rejected_and_nothing_is_stored(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_bad']);
        $task = $this->task($owner, null);

        $response = $this->actingAs($owner)->post('/attachments', [
            'task_id' => $task->id,
            'document' => $this->file('payload.exe', 'application/x-msdownload'),
        ]);

        $response->assertRedirect('/attachments');
        $response->assertSessionHas('error');
        $this->assertSame(0, Document::count());
        $this->assertStringContainsString('not accepted', session('error'));
    }

    public function test_the_owner_can_download_their_receipt(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_download']);
        $task = $this->task($owner, null);

        $this->actingAs($owner)->post('/attachments', [
            'task_id' => $task->id,
            'document' => $this->file('confirmation.txt', 'text/plain', 'the confirmation text'),
        ]);

        $document = Document::first();

        $response = $this->actingAs($owner)->get(route('attachments.download', $document));

        $response->assertOk();
        $this->assertStringContainsString('confirmation.txt', $response->headers->get('Content-Disposition'));
    }

    public function test_the_assigned_agent_can_download_but_an_unrelated_user_cannot(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_owner2']);
        $agent = User::factory()->agent()->create(['workos_id' => 'att_agent2']);
        $stranger = User::factory()->create(['workos_id' => 'att_stranger']);

        $task = $this->task($owner, $agent);

        $this->actingAs($owner)->post('/attachments', [
            'task_id' => $task->id,
            'document' => $this->file('bill.txt', 'text/plain', 'the bill text'),
        ]);

        $document = Document::first();

        $this->actingAs($agent)->get(route('attachments.download', $document))->assertOk();
        $this->actingAs($stranger)->get(route('attachments.download', $document))->assertForbidden();
    }

    public function test_a_user_cannot_attach_files_to_someone_elses_task(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_owner3']);
        $stranger = User::factory()->create(['workos_id' => 'att_stranger3']);

        $task = $this->task($owner, null);

        $this->actingAs($stranger)->post('/attachments', [
            'task_id' => $task->id,
            'document' => $this->file('fake.pdf', 'application/pdf'),
        ])->assertForbidden();

        $this->assertSame(0, Document::count());
    }

    public function test_the_agent_attaches_the_receipt_from_the_desk(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_owner4']);
        $agent = User::factory()->agent()->create(['workos_id' => 'att_agent4']);

        $task = $this->task($owner, $agent);

        $response = $this->actingAs($agent)->post(route('agent.document', $task), [
            'document' => $this->file('receipt.pdf', 'application/pdf', '%PDF-1.4 agent receipt'),
        ]);

        $response->assertRedirect(route('agent.workbench', $task));

        $document = Document::first();
        $this->assertNotNull($document);
        $this->assertSame($agent->id, $document->uploaded_by);
        $this->assertStringContainsString('Uploaded receipt.pdf', TaskEvent::orderBy('id', 'desc')->first()->message);
    }

    public function test_a_missing_file_is_rejected(): void
    {
        $owner = User::factory()->create(['workos_id' => 'att_missing']);
        $task = $this->task($owner, null);

        $response = $this->actingAs($owner)->post('/attachments', ['task_id' => $task->id]);

        $response->assertRedirect();
        $response->assertSessionHas('errors');
        $this->assertSame(0, Document::count());
    }
}
