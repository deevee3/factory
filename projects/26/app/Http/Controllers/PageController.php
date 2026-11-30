<?php

namespace App\Http\Controllers;

use App\Models\CopyReviewFlag;
use App\Models\Export;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\Rule;
use App\Models\SeedPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    /**
     * Every field of a plain page, in the order the editor shows them.
     */
    protected const FIELDS = ['title', 'offer', 'audience', 'why', 'proof', 'cta', 'contact'];

    /**
     * New page: creates a draft row and opens the editor.
     */
    public function create(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->canCreatePage()) {
            return redirect()->route('dashboard')
                ->with('error', 'The free plan allows one page. Upgrade to Template or Build for more pages.');
        }

        $page = Page::create([
            'user_id' => $user->id,
            'status' => 'draft',
            'title' => 'Untitled page',
        ]);

        return redirect()->route('pages.edit', $page)
            ->with('status', 'Draft created. Fill in the fields and publish when it is ready.');
    }

    /**
     * The editor.
     */
    public function edit(Page $page): View
    {
        $this->authorizePage($page);

        return view('pages.edit', [
            'page' => $page,
            'flags' => $page->flags()->orderBy('id')->get(),
            'banned' => Rule::where('type', 'banned')->orderBy('word')->get(),
            'allowed' => Rule::where('type', 'allowed')->orderBy('word')->get(),
        ]);
    }

    /**
     * Save draft: stores the fields and records a revision.
     */
    public function save(Request $request, Page $page): RedirectResponse
    {
        $this->authorizePage($page);

        $page->update($this->fieldValues($request));

        PageRevision::create(array_merge($this->fieldValues($request), ['page_id' => $page->id]));

        return redirect()->route('pages.edit', $page)
            ->with('status', 'Draft saved.');
    }

    /**
     * Preview: renders the saved fields the way a visitor will see them,
     * with the copy review flags and the publish/export actions.
     */
    public function preview(Page $page): View
    {
        $this->authorizePage($page);

        return view('pages.preview', [
            'page' => $page,
            'flags' => CopyReviewFlag::where('page_id', $page->id)->get(),
        ]);
    }

    /**
     * Publish: title, offer, CTA, and contact are required. Publish gets a
     * slug; if the slug is taken, a number is appended.
     */
    public function publish(Request $request, Page $page): RedirectResponse
    {
        $this->authorizePage($page);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'offer' => ['required', 'string'],
            'cta' => ['required', 'string'],
            'contact' => ['required', 'email'],
        ]);

        $page->update(array_merge($this->fieldValues($request), [
            'status' => 'published',
            'published_at' => now(),
            'slug' => $this->uniqueSlug($validated['title'], $page),
        ]));

        return redirect()->route('page.public', $page->slug)
            ->with('status', 'Published: /p/'.$page->slug);
    }

    /**
     * Delete: the editor asks for confirmation before this runs.
     */
    public function destroy(Request $request, Page $page): RedirectResponse
    {
        $this->authorizePage($page);

        $page->delete();

        return redirect()->route('dashboard')->with('status', 'Page deleted.');
    }

    /**
     * Copy review: scan every field against the rules and store the flags.
     */
    public function copyReview(Request $request, Page $page): RedirectResponse
    {
        $this->authorizePage($page);

        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Copy review is part of the Template or Build plan.');
        }

        $page->update($this->fieldValues($request));

        $banned = Rule::where('type', 'banned')->pluck('word')->all();
        $allowed = Rule::where('type', 'allowed')->pluck('word')->all();
        $suggestion = $allowed[0] ?? 'plain';

        CopyReviewFlag::where('page_id', $page->id)->delete();

        foreach (self::FIELDS as $field) {
            foreach ($banned as $word) {
                if (str_contains(mb_strtolower((string) $page->$field), mb_strtolower($word))) {
                    CopyReviewFlag::create([
                        'page_id' => $page->id,
                        'field_name' => $field,
                        'banned_word' => $word,
                        'suggested_word' => $suggestion,
                    ]);
                }
            }
        }

        $count = CopyReviewFlag::where('page_id', $page->id)->count();

        return redirect()->route('pages.edit', $page)
            ->with($count > 0 ? 'error' : 'status', $count > 0
                ? "Copy review found {$count} marketing words. Replace them or edit the field."
                : 'Copy review found no marketing words.');
    }

    /**
     * Replace: swap a flagged banned word with the first allowed word.
     */
    public function replace(Request $request, Page $page): RedirectResponse
    {
        $this->authorizePage($page);

        $validated = $request->validate([
            'field' => ['required', 'string', 'in:title,offer,audience,why,proof,cta,contact'],
            'word' => ['required', 'string'],
        ]);

        $flag = CopyReviewFlag::where('page_id', $page->id)
            ->where('field_name', $validated['field'])
            ->where('banned_word', $validated['word'])
            ->first();

        if (! $flag) {
            return redirect()->route('pages.edit', $page)
                ->with('error', 'That word is not flagged in this page.');
        }

        $value = (string) $page->{$validated['field']};
        $replacement = $flag->suggested_word ?: 'plain';

        $page->update([
            $validated['field'] => str_replace($validated['word'], $replacement, $value),
        ]);

        $flag->delete();

        return redirect()->route('pages.edit', $page)
            ->with('status', 'Replaced "'.strtolower($validated['word']).'" with "'.strtolower($replacement).'".');
    }

    /**
     * Export HTML: download the plain page and record the export.
     */
    public function export(Request $request, Page $page): Response|RedirectResponse
    {
        $this->authorizePage($page);

        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Export HTML is part of the Template or Build plan.');
        }

        $filename = ($page->slug ?: 'page').'.html';

        Export::create(['page_id' => $page->id, 'filename' => $filename]);

        $html = "<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n<meta charset=\"utf-8\">\n<title>".
            htmlspecialchars($page->title, ENT_QUOTES, 'UTF-8')."</title>\n</head>\n<body>\n".
            $page->toPlainHtml()."\n</body>\n</html>\n";

        return new Response($html, 200, [
            'Content-Type' => 'text/html',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Build brief page.
     */
    public function brief(Request $request): View|RedirectResponse
    {
        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Build brief is part of the Build plan.');
        }

        return view('pages.brief', [
            'template' => SeedPage::first(),
        ]);
    }

    /**
     * Generate: turn a service description into a plain page draft using
     * the seed template.
     */
    public function generateBrief(Request $request): RedirectResponse
    {
        if (! $request->user()->isPaid()) {
            return redirect()->route('billing')
                ->with('error', 'Build brief is part of the Build plan.');
        }

        $validated = $request->validate([
            'brief' => ['required', 'string', 'max:2000'],
        ]);

        $template = SeedPage::first();
        $brief = trim($validated['brief']);
        $contact = $request->user()->settings()->contact_email ?: $request->user()->email;

        $sentences = preg_split('/(?<=[.!?])\s+/', $brief) ?: [];
        $firstSentence = trim($sentences[0] ?? $brief);

        $page = Page::create([
            'user_id' => $request->user()->id,
            'status' => 'draft',
            'brief' => $brief,
            'title' => mb_substr($firstSentence, 0, 120) ?: ($template?->title ?? 'Untitled page'),
            'offer' => $firstSentence ?: ($template?->offer ?? ''),
            'audience' => $template?->audience ?? '',
            'why' => $template?->why ?? '',
            'proof' => $template?->proof ?? '',
            'cta' => 'Email me at '.$contact,
            'contact' => $contact,
        ]);

        return redirect()->route('pages.edit', $page)
            ->with('status', 'Draft generated from the brief. Edit it, then publish.');
    }

    protected function authorizePage(Page $page): void
    {
        if ($page->user_id !== auth()->id()) {
            abort(404);
        }
    }

    protected function fieldValues(Request $request): array
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            // Only fields the request actually sent are written, so a
            // copy review never wipes fields it was not given.
            if ($request->has($field)) {
                $values[$field] = trim((string) $request->input($field, ''));
            }
        }

        if ($request->has('brief')) {
            $values['brief'] = trim((string) $request->input('brief'));
        }

        return $values;
    }

    protected function uniqueSlug(string $title, Page $page): string
    {
        $base = Str::slug($title) ?: 'page';
        $slug = $base;
        $index = 2;

        while (Page::where('slug', $slug)->where('id', '!=', $page->id)->exists()) {
            $slug = $base.'-'.$index;
            $index++;
        }

        return $slug;
    }
}
