@extends('layouts.app')

@section('title', 'Help')

@section('content')
    <div class="card">
        <h1>The anchor method</h1>
        <p>
            A home base is not a lease. It is one thing you can count on. Hearthline asks for one anchor,
            then gives one next action from the rule table the org stores. Do that one thing, mark it done,
            and the org can see progress in the staff report.
        </p>
    </div>

    <div class="card">
        <h2>The rule table</h2>
        <table>
            <thead>
                <tr>
                    <th>Anchor keyword</th>
                    <th>Next action</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->keyword }}</td>
                        <td>{{ $rule->next_action }}</td>
                    </tr>
                @endforeach
                @if ($defaultRule)
                    <tr>
                        <td>no match</td>
                        <td>{{ $defaultRule->next_action }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
        <p class="muted">Keyword matching is case-insensitive: exact keyword first, then the default rule.</p>
    </div>

    <div class="card">
        <h2>Privacy</h2>
        <p>
            Anchors, actions, completions, resources, and report data are stored in the shared database
            for the organization that created them. Clients only see their own anchor and their org’s
            published resources. Staff can only see clients in their own organization. Only transient form
            drafts and UI state live in the browser.
        </p>
        <p class="muted">
            Deactivating a client account closes their sign-in but keeps their anchor history for staff.
        </p>
    </div>
@endsection
