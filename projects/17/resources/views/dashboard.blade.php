@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>Welcome back, {{ $user->name }}</h2>
        <p class="muted">{{ $user->email }}</p>
        <p>
            Plan: <span class="badge plan">{{ ucfirst($plan) }}</span>
            @if ($plan === 'free')
                <span class="muted">Free plan: one audit, no custom rules, no CSV export.</span>
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
            <a class="button secondary" href="{{ route('settings') }}">Account settings</a>
        </div>
    </div>

    <div class="card">
        <h2>New audit</h2>
        @if ($canCreateAudit)
            <form method="POST" action="{{ route('audits.store') }}">
                @csrf
                <label for="name">Audit name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required>
                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Create audit</button>
                </div>
            </form>
        @else
            <p>The Free plan includes one audit, and you already have one. Custom rules and CSV export
                come with the Audit Pilot or Team Audit plan.</p>
            <div class="row">
                <a class="button" href="{{ route('billing') }}">Upgrade plan</a>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Audits</h2>
        @if ($audits->count())
            <table>
                <tr><th>Audit</th><th>Tasks</th><th>Rules</th><th>Details</th><th></th></tr>
                @foreach ($audits as $audit)
                    <tr>
                        <td>{{ $audit->name }}</td>
                        <td>{{ $audit->tasks->count() }}</td>
                        <td>{{ $audit->rules->count() }}</td>
                        <td class="muted">{{ $audit->details->count() }} total · {{ $audit->details->where('active', false)->count() }} removed</td>
                        <td class="row">
                            <a href="{{ route('audits.show', $audit) }}">Workspace</a>
                            <a href="{{ route('audits.preview', $audit) }}">Preview</a>
                            <a href="{{ route('audits.report', $audit) }}">Report</a>
                        </td>
                    </tr>
                @endforeach
            </table>
        @else
            <p class="muted">No audits yet.</p>
        @endif
    </div>

    <div class="card">
        <h2>Recent audit events</h2>
        @if ($trail)
            <ul class="events">
                @foreach ($trail as $item)
                    <li>{{ $item['at']->format('Y-m-d H:i') }} — {{ $item['text'] }}</li>
                @endforeach
            </ul>
        @else
            <p class="muted">Nothing has happened in this account yet.</p>
        @endif
    </div>
@endsection
