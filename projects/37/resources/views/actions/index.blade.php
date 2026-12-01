@extends('layouts.app')

@section('title', 'Action timeline')

@section('content')
    <h1>Action timeline — {{ $team->name }}</h1>

    <div class="card">
        <form method="GET" action="{{ route('actions.index') }}" class="row">
            <label for="status" style="margin:0">Status</label>
            <select id="status" name="status">
                <option value="">all</option>
                <option value="proposed" {{ $filters['status'] === 'proposed' ? 'selected' : '' }}>proposed</option>
                <option value="executed" {{ $filters['status'] === 'executed' ? 'selected' : '' }}>executed</option>
                <option value="undone" {{ $filters['status'] === 'undone' ? 'selected' : '' }}>undone</option>
            </select>

            <label for="reversible" style="margin:0">Undo</label>
            <select id="reversible" name="reversible">
                <option value="">all</option>
                <option value="yes" {{ $filters['reversible'] === 'yes' ? 'selected' : '' }}>reversible</option>
                <option value="no" {{ $filters['reversible'] === 'no' ? 'selected' : '' }}>irreversible</option>
            </select>

            <label for="q" style="margin:0">Search</label>
            <input type="text" id="q" name="q" value="{{ $filters['q'] }}" placeholder="intent, target or effect">

            <button type="submit" class="button secondary">Filter</button>
        </form>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Intent / target</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Control</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($actions as $action)
                    @include('partials.action-row', ['action' => $action])
                @empty
                    <tr><td colspan="5" class="muted">No actions match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="muted">{{ count($actions) }} action(s) shown. Filters are applied on the server.</p>
    </div>
@endsection
