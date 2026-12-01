@extends('layouts.app')

@section('title', 'Trigger rules')

@section('content')
    <h1>Trigger rules</h1>
    <p class="muted">Switch a rule off or change its severity. Every change is saved to the shared database
        and is used by the next check.</p>

    @if ($rules->isEmpty())
        <div class="card">
            <p class="empty">No rules in the database yet — run <span class="mono">php artisan db:seed</span> to load the PRD rules.</p>
        </div>
    @else
        @foreach ($rules as $rule)
            <div class="card">
                <h2>{{ $rule->trigger_type }} <span class="badge {{ $rule->active ? 'active' : 'draft' }}">{{ $rule->active ? 'active' : 'inactive' }}</span></h2>
                <p>{{ $rule->rule_text }}</p>
                <p class="mono muted">Looks for: {{ implode(', ', $rule->keywords) }} — missing: {{ implode(', ', $rule->missing_signals) }}</p>
                <p>Fix: {{ $rule->fix }}</p>
                <p>Why it matters: {{ $rule->why_it_matters }}</p>
                <p>Estimated impact: {{ $rule->estimated_impact }}</p>

                <form method="POST" action="{{ route('rules.update', $rule) }}">
                    @csrf
                    <label for="severity-{{ $rule->id }}">Severity (1-10)</label>
                    <input type="number" id="severity-{{ $rule->id }}" name="severity" min="1" max="10" value="{{ $rule->severity }}">
                    <label for="active-{{ $rule->id }}">Active</label>
                    <select id="active-{{ $rule->id }}" name="active">
                        <option value="1" {{ $rule->active ? 'selected' : '' }}>Active</option>
                        <option value="0" {{ $rule->active ? '' : 'selected' }}>Inactive</option>
                    </select>
                    <div class="row" style="margin-top: 10px;">
                        <button type="submit" class="button">Save changes</button>
                    </div>
                </form>
            </div>
        @endforeach
    @endif
@endsection
