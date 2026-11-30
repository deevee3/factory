<?php

namespace App\Http\Controllers;

use App\Models\LearningArtifact;
use App\Models\LearningChecklistItem;
use App\Models\LearningReflection;
use App\Models\LearningSprint;
use App\Models\LearningUserSprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SprintController extends Controller
{
    /**
     * Sprint builder: goal, level, and time available.
     */
    public function create(Request $request): View
    {
        $user = Auth::user();

        return view('sprints/create', [
            'user' => $user,
            'rules' => LearningSprint::orderBy('goal_category')->get(),
            'previousGoal' => $user->goal ?? $user->sprints()->latest()->value('goal_text'),
        ]);
    }

    /**
     * Apply the Sprint Generation Rule and create the sprint + checklist.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'goal' => ['required', 'string', 'max:500'],
            'level' => ['required', 'string', 'in:Beginner,Intermediate'],
            'time_hours' => ['required', 'integer', 'min:1', 'max:40'],
        ]);

        [$rule, $matched] = LearningSprint::matchRule(
            $validated['goal'],
            $validated['level'],
            $validated['time_hours'],
        );

        if ($rule === null) {
            return redirect()->route('sprints.create')
                ->with('error', 'No sprint rules are seeded yet. Run php artisan db:seed.');
        }

        $sprint = LearningUserSprint::create([
            'user_id' => Auth::id(),
            'sprint_id' => $rule->id,
            'goal_text' => $validated['goal'],
            'level' => $validated['level'],
            'time_hours' => $validated['time_hours'],
            'status' => 'active',
            'progress_percent' => 0,
            'checkpoint_completed' => false,
        ]);

        foreach ($rule->tasks_json ?? [] as $index => $task) {
            LearningChecklistItem::create([
                'user_sprint_id' => $sprint->id,
                'task_order' => $index + 1,
                'task_text' => $task,
            ]);
        }

        $user = Auth::user();
        $user->goal = $validated['goal'];
        $user->save();

        $sprint->syncState();

        return redirect()->route('sprints.show', $sprint)
            ->with('status', $matched
                ? 'Sprint built from the rule for '.($rule->goal_category).'.'
                : 'No keyword in that goal matched the Sprint Generation Rule, so we used the Data Analytics fallback rule.');
    }

    /**
     * Sprint detail: tasks, resources, progress, artifact, reflection.
     */
    public function show(Request $request, LearningUserSprint $sprint): View
    {
        $this->authorizeSprint($request, $sprint);

        return view('sprints/show', [
            'sprint' => $sprint,
            'items' => $sprint->items,
            'artifact' => $sprint->artifact,
            'reflection' => $sprint->reflection,
        ]);
    }

    /**
     * Toggle a checklist item and recalculate progress.
     */
    public function toggleTask(Request $request, LearningUserSprint $sprint, LearningChecklistItem $item): RedirectResponse
    {
        $this->authorizeSprint($request, $sprint);

        if ($item->user_sprint_id !== $sprint->id) {
            abort(404);
        }

        $item->completed = $request->boolean('completed');
        $item->completed_at = $item->completed ? now() : null;
        $item->save();

        $sprint->syncState();

        return redirect()->route('sprints.show', $sprint)
            ->with('status', $item->completed ? 'Task marked done.' : 'Task reopened.');
    }

    /**
     * Mark the checkpoint complete (or reopen it).
     */
    public function checkpoint(Request $request, LearningUserSprint $sprint): RedirectResponse
    {
        $this->authorizeSprint($request, $sprint);

        $sprint->checkpoint_completed = ! $sprint->checkpoint_completed;
        $sprint->syncState();

        return redirect()->route('sprints.show', $sprint)
            ->with('status', $sprint->checkpoint_completed ? 'Checkpoint marked complete.' : 'Checkpoint reopened.');
    }

    /**
     * Submit the artifact: pasted text and/or an uploaded file.
     * If the upload fails, the submitted text is kept and the user retries.
     */
    public function storeArtifact(Request $request, LearningUserSprint $sprint): RedirectResponse
    {
        $this->authorizeSprint($request, $sprint);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
            'file' => ['nullable', 'file', 'max:8192'],
        ]);

        if (! $validated['title'] && ! ($validated['body'] ?? '') && ! $request->hasFile('file')) {
            return redirect()->route('sprints.show', $sprint)
                ->with('error', 'Add artifact text or attach a file before submitting.');
        }

        $filePath = null;

        if ($request->hasFile('file')) {
            try {
                $filePath = Storage::disk('public')->save(
                    'artifacts/'.$sprint->id.'/'.$request->file('file')->getClientOriginalName(),
                    $request->file('file')->get(),
                );
            } catch (\Throwable $e) {
                return redirect()->route('sprints.show', $sprint)
                    ->withInput()
                    ->with('error', 'The file upload failed ('.$e->getMessage().'). Your artifact text was kept — try the upload again.');
            }
        }

        $artifact = $sprint->artifact;

        if ($artifact) {
            $artifact->title = $validated['title'];
            $artifact->body = $validated['body'];
            if ($filePath !== null) {
                $artifact->file_path = $filePath;
            }
            $artifact->submitted_at = now();
            $artifact->save();
        } else {
            $artifact = LearningArtifact::create([
                'user_sprint_id' => $sprint->id,
                'title' => $validated['title'],
                'body' => $validated['body'],
                'file_path' => $filePath,
                'submitted_at' => now(),
                'review_status' => 'submitted',
            ]);
        }

        $sprint->syncState();

        return redirect()->route('artifacts.show', $artifact)
            ->with('status', 'Artifact submitted. Here is the next action on your sprint.');
    }

    /**
     * Save the reflection in the shared database.
     */
    public function storeReflection(Request $request, LearningUserSprint $sprint): RedirectResponse
    {
        $this->authorizeSprint($request, $sprint);

        $validated = $request->validate([
            'reflection_text' => ['required', 'string', 'max:5000'],
        ]);

        LearningReflection::updateOrCreate(
            ['user_sprint_id' => $sprint->id],
            ['reflection_text' => $validated['reflection_text']],
        );

        return redirect()->route('sprints.show', $sprint)
            ->with('status', 'Reflection saved.');
    }

    protected function authorizeSprint(Request $request, LearningUserSprint $sprint): void
    {
        if ($sprint->user_id !== $request->user()->id) {
            abort(403, 'That sprint belongs to another learner.');
        }
    }
}
