<?php

namespace App\Http\Controllers;

use App\Models\Deliverable;
use App\Models\DeliverableEvent;
use App\Models\IncidentResponse;
use App\Models\ReviewerAssignment;
use App\Models\WebhookEvent;
use Illuminate\View\View;

class AuditController extends Controller
{
    /**
     * Admin audit: deliverable workflow events, Stripe webhook events, reviewer
     * assignments, and incident responses. Read-only — nothing here destroys
     * anything.
     */
    public function index(): View
    {
        return view('audit', [
            'deliverableEvents' => DeliverableEvent::orderBy('created_at', 'desc')->limit(50)->get(),
            'webhookEvents' => WebhookEvent::orderBy('received_at', 'desc')->limit(50)->get(),
            'assignments' => ReviewerAssignment::orderBy('assigned_at', 'desc')->limit(50)->get(),
            'responses' => IncidentResponse::orderBy('created_at', 'desc')->limit(50)->get(),
            'deliverables' => Deliverable::orderBy('created_at', 'desc')->limit(50)->get(),
        ]);
    }
}
