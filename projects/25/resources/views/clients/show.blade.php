@extends('layouts.app')

@section('title', 'Client home')

@section('content')
    <div class="card">
        <h1>{{ $client->display_name }}’s home base <span class="anchor-line" aria-hidden="true"></span></h1>
        <p class="muted">
            Account status: {{ $client->status }} ·
            Org: {{ $org->name }} ({{ $org->license_status }})
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('anchors.workspace', $client) }}">
                {{ $anchor ? 'Edit anchor' : 'Set an anchor' }}
            </a>
            <a class="button secondary" href="{{ route('anchors.history', $client) }}">Anchor history</a>
        </div>
    </div>

    <div class="card">
        <h2>Housing situation</h2>
        <p>Where you live now: {{ $client->housing_situation ?: 'not recorded yet' }}</p>
        <p>What feels unstable: {{ $client->instability_notes ?: 'not recorded yet' }}</p>
        <p>Stability you want: {{ $client->desired_stability ?: 'not recorded yet' }}</p>

        <form method="POST" action="{{ route('clients.update', $client) }}">
            @csrf
            <label for="housing_situation">Where you live now</label>
            <input type="text" id="housing_situation" name="housing_situation" value="{{ $client->housing_situation }}">
            <label for="instability_notes">What feels unstable</label>
            <input type="text" id="instability_notes" name="instability_notes" value="{{ $client->instability_notes }}">
            <label for="desired_stability">Stability you want</label>
            <input type="text" id="desired_stability" name="desired_stability" value="{{ $client->desired_stability }}">
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save details</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Current anchor and next action</h2>
        @if ($anchor)
            <p>Your anchor: “{{ $anchor->anchor_text }}”</p>
            <p>Next action: “{{ $action?->action_text }}”</p>
            <p>
                Completed:
                <span class="badge {{ $anchor->isCompleted() ? 'done' : '' }}">
                    {{ $anchor->isCompleted() ? 'yes' : 'no' }}
                </span>
            </p>
            @if (! $anchor->isCompleted())
                <form method="POST" action="{{ route('anchors.complete', $anchor) }}" style="margin-top: 10px;">
                    @csrf
                    <label for="note">Note about the completion (optional)</label>
                    <input type="text" id="note" name="note">
                    <div class="row" style="margin-top: 10px;">
                        <button type="submit" class="button">Mark complete</button>
                    </div>
                </form>
            @else
                <p class="muted">Completed {{ $anchor->completionEvents()->first()?->completed_at?->format('M j, Y H:i') }}</p>
            @endif
        @else
            <p>
                Your anchor: “{{ $sample->anchor_text }}”<br>
                Next action: “{{ $sample->next_action }}”<br>
                Completed: {{ $sample->completed ? 'yes' : 'no' }}
            </p>
            <p class="muted">This is the sample anchor. Set your own anchor to get an action that fits you.</p>
        @endif
    </div>

    <div class="card">
        <h2>Your organization’s resources</h2>
        @if ($resources->isEmpty())
            <p class="muted">No resources published yet.</p>
        @else
            <ul>
                @foreach ($resources as $resource)
                    <li>
                        <strong>{{ $resource->title }}</strong>
                        @if ($resource->description)
                            — {{ $resource->description }}
                        @endif
                        @if ($resource->url)
                            · <a href="{{ $resource->url }}">{{ $resource->url }}</a>
                        @endif
                        @if ($org->isPaid() && $resource->referral_path)
                            <div class="muted">Referral path: {{ $resource->referral_path }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if (! $org->isPaid())
                <p class="muted">Referral paths appear when the organization holds a paid Org License.</p>
            @endif
        @endif
    </div>

    @if (auth()->user()->isStaff())
        <div class="card">
            <h2>Client onboarding</h2>
            <form method="POST" action="{{ route('clients.invite', $client) }}">
                @csrf
                <label for="invite_email">Invite email</label>
                <input type="email" id="invite_email" name="email" value="{{ $client->invites()->first()?->email }}">
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Send invite link</button>
                    @if ($client->status === 'active')
                        <button type="submit" class="button secondary"
                            formaction="{{ route('clients.deactivate', $client) }}">Deactivate account</button>
                    @else
                        <button type="submit" class="button secondary"
                            formaction="{{ route('clients.activate', $client) }}">Reactivate account</button>
                    @endif
                </div>
            </form>
            @if ($client->invites()->count())
                <p class="muted">
                    Latest invite: {{ $client->invites()->first()->email }}
                    ({{ $client->invites()->first()->status }},
                    expires {{ $client->invites()->first()->expires_at->format('M j, Y') }}) —
                    <a href="{{ route('invites.show', $client->invites()->first()->token) }}">link</a>
                </p>
            @endif
        </div>
    @endif
@endsection
