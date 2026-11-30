@extends('layouts.app')

@section('title', 'Rule editor')

@section('content')
    <div class="card">
        <h1>Rule editor</h1>
        <p class="muted">Admin only. Keyword rules, scenario outcomes, hold seconds, and needs-user
            alerts are read live by the task pages — change them here and they apply immediately,
            no redeploy.</p>
    </div>

    <div class="card">
        <h2>Add a rule</h2>
        <form method="POST" action="{{ route('rules.store') }}">
            @csrf
            <label for="keyword">Keyword to look for in the transcript</label>
            <input type="text" id="keyword" name="keyword" placeholder="escalation" required>

            <label for="scenario">Scenario</label>
            <input type="text" id="scenario" name="scenario" placeholder="Medical bill dispute">

            <label for="hold_seconds">Hold seconds</label>
            <input type="text" id="hold_seconds" name="hold_seconds" value="180" required>

            <label for="outcome">Outcome shown</label>
            <input type="text" id="outcome" name="outcome" placeholder="Dispute opened">

            <label for="needs_user">What the user must do (optional)</label>
            <input type="text" id="needs_user" name="needs_user" placeholder="Upload the bill">

            <label for="alert_rule">Alert type</label>
            <select id="alert_rule" name="alert_rule" required>
                <option value="alert">Alert</option>
                <option value="approve_reject">Approve/reject prompt</option>
                <option value="none">No alert, outcome only</option>
            </select>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add rule</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Rules</h2>
        @foreach ($rules as $rule)
            <form method="POST" action="{{ route('rules.update', $rule) }}">
                @csrf
                @method('PUT')
                <h3 class="mono">Rule #{{ $rule->id }} — "{{ $rule->keyword }}"</h3>
                <div class="row">
                    <input type="text" name="keyword" value="{{ $rule->keyword }}" style="max-width:160px">
                    <input type="text" name="scenario" value="{{ $rule->scenario }}" style="max-width:180px">
                    <input type="text" name="hold_seconds" value="{{ $rule->hold_seconds }}" style="max-width:90px">
                    <input type="text" name="outcome" value="{{ $rule->outcome }}" style="max-width:180px">
                    <input type="text" name="needs_user" value="{{ $rule->needs_user }}" style="max-width:180px">
                    <select name="alert_rule" style="max-width:160px">
                        @foreach (App\Models\Rule::ALERT_RULES as $alertRule)
                            <option value="{{ $alertRule }}" {{ $rule->alert_rule === $alertRule ? 'selected' : '' }}>{{ $alertRule }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="button">Save</button>
                </div>
            </form>
            <form class="inline" method="POST" action="{{ route('rules.destroy', $rule) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="button danger">Delete rule</button>
            </form>
        @endforeach
    </div>

    <div class="card">
        <h2>Scenarios</h2>
        @foreach ($scenarios as $scenario)
            <form method="POST" action="{{ route('scenarios.update', $scenario) }}">
                @csrf
                @method('PUT')
                <h3 class="mono">{{ $scenario->name }}</h3>
                <div class="row">
                    <input type="text" name="name" value="{{ $scenario->name }}" style="max-width:180px">
                    <input type="text" name="keywords" value="{{ $scenario->keywords }}" style="max-width:200px">
                    <input type="text" name="hold_seconds" value="{{ $scenario->hold_seconds }}" style="max-width:90px">
                    <input type="text" name="outcome" value="{{ $scenario->outcome }}" style="max-width:180px">
                    <input type="text" name="needs_user" value="{{ $scenario->needs_user }}" style="max-width:180px">
                    <button type="submit" class="button">Save scenario</button>
                </div>
                <textarea name="transcript_seed">{{ $scenario->transcript_seed }}</textarea>
            </form>
        @endforeach
    </div>
@endsection
