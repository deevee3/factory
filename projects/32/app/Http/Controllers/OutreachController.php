<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Services\OutreachMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class OutreachController extends Controller
{
    /**
     * Outreach queue: every message with its Draft / Queued / Sent status.
     */
    public function index(): View
    {
        $user = Auth::user();

        return view('outreach.index', [
            'messages' => Message::whereHas('teardown.target', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->orderByDesc('created_at')->get(),
            'smtpConfigured' => OutreachMailer::configured(),
        ]);
    }

    /**
     * Send via SMTP. When SMTP is not configured the message stays queued and
     * the page names the variables to set — the send is a bypass, never a
     * build failure.
     */
    public function send(Request $request, Message $message): RedirectResponse
    {
        $owned = $this->ownedMessage($request, $message);

        if ($owned) {
            return $owned;
        }

        if (! $request->user()->isPaid()) {
            return redirect()->route('outreach.index')
                ->with('error', 'Sending via SMTP is a Pilot feature. Subscribe on the Billing page ($49/mo) to send from the queue.');
        }

        if (! OutreachMailer::configured()) {
            $message->update(['status' => 'Queued']);
            $message->record('queued', $request->user()->email);

            return redirect()->route('outreach.index')
                ->with('error', 'SMTP is not configured: set '.implode(', ', OutreachMailer::missingVariables()).' in .env. The message was queued instead of sent; use "Mark sent" when you send it by hand.');
        }

        $target = $message->teardown->target;

        try {
            Mail::mailer('smtp')->raw($message->body, function ($mail) use ($target) {
                $mail->to($target->recipient_email, $target->company);
                $mail->subject('Teardown: '.$target->company);
            });
        } catch (\Throwable $e) {
            $message->update(['status' => 'Queued']);
            $message->record('send_failed', $request->user()->email);

            return redirect()->route('outreach.index')
                ->with('error', 'SMTP send failed: '.$e->getMessage().' The message stays queued — you can mark it sent manually.');
        }

        $message->update(['status' => 'Sent', 'sent_at' => now()]);
        $message->record('sent', $request->user()->email);

        return redirect()->route('outreach.index')
            ->with('status', 'Message sent to '.$target->recipient_email.' via SMTP.');
    }

    /**
     * Mark sent: records a manual send in app32_outreach_events.
     */
    public function markSent(Request $request, Message $message): RedirectResponse
    {
        $owned = $this->ownedMessage($request, $message);

        if ($owned) {
            return $owned;
        }

        $message->update(['status' => 'Sent', 'sent_at' => now()]);
        $message->record('mark_sent', $request->user()->email);

        return redirect()->route('outreach.index')
            ->with('status', 'Marked as sent by '.$request->user()->email);
    }

    /**
     * Edit a draft before it goes out (free users can do this too).
     */
    public function update(Request $request, Message $message): RedirectResponse
    {
        $owned = $this->ownedMessage($request, $message);

        if ($owned) {
            return $owned;
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $message->update(['body' => $validated['body']]);
        $message->record('edited', $request->user()->email);

        return redirect()->route('outreach.index')
            ->with('status', 'Draft updated.');
    }

    /**
     * Export CSV: the whole queue for this account (Pilot feature).
     */
    public function export(Request $request): Response
    {
        $user = $request->user();

        if (! $user->isPaid()) {
            // A CSV download cannot carry a flash message; send the reason in
            // the file itself so the failure is legible rather than silent.
            $csv = "Export blocked\n\"CSV export is a Pilot feature. Subscribe on the Billing page (49 USD/mo) to download the outreach queue.\"\n";

            return response($csv, 200, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $messages = Message::whereHas('teardown.target', function ($query) use ($user) {
            $query->where('user_id', $user->id);
        })->orderBy('created_at')->get();

        $rows = [['company', 'url', 'recipient', 'trigger_type', 'status', 'sent_at', 'body']];

        foreach ($messages as $message) {
            $target = $message->teardown->target;

            $rows[] = [
                $target->company,
                $target->url,
                $target->recipient_email,
                $message->teardown->trigger_type,
                $message->status,
                $message->sent_at ? $message->sent_at->format('Y-m-d H:i') : '',
                $message->body,
            ];

            $message->record('exported', $user->email);
        }

        $csv = implode("\n", array_map(
            fn (array $row) => implode(',', array_map(fn (string $cell) => '"'.str_replace('"', '""', $cell).'"', $row)),
            $rows
        ));

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="signalteardown-outreach.csv"',
        ]);
    }

    /**
     * Returns a redirect when the message does not belong to the signed-in
     * user, or null when the user may act on it.
     */
    private function ownedMessage(Request $request, Message $message): ?RedirectResponse
    {
        if ($message->teardown === null || $message->teardown->target->user_id !== $request->user()->id) {
            return redirect()->route('outreach.index')
                ->with('error', 'That outreach message belongs to another account.');
        }

        return null;
    }
}
