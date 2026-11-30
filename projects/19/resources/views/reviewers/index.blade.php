@extends('layouts.app')

@section('title', 'Reviewers')

@section('content')
    <div class="card">
        <h1>Reviewer onboarding</h1>
        <p class="muted">The factory admin names the humans who take the blame. Deactivating a reviewer removes them from the queue.</p>

        <form method="POST" action="{{ route('reviewers.store') }}">
            @csrf
            <label for="name">Reviewer name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>

            <label for="role">Role</label>
            <input type="text" id="role" name="role" value="{{ old('role', 'Operations Reviewer') }}" required>

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required>

            <label for="max_deliverables">Maximum deliverables</label>
            <input type="number" id="max_deliverables" name="max_deliverables" value="{{ old('max_deliverables', 3) }}" min="1" max="50">

            <label for="active_hours">Active hours</label>
            <input type="text" id="active_hours" name="active_hours" value="{{ old('active_hours', 'Mon-Fri 09:00-17:00') }}">

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Add reviewer</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Reviewers</h2>
        <table>
            <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach ($reviewers as $reviewer)
                    <tr>
                        <td><a href="{{ route('reviewers.show', $reviewer) }}">{{ $reviewer->name }}</a></td>
                        <td>{{ $reviewer->role }}</td>
                        <td>{{ $reviewer->email }}</td>
                        <td><span class="badge {{ $reviewer->active ? 'paid' : 'unpaid' }}">{{ $reviewer->active ? 'active' : 'deactivated' }}</span></td>
                        <td>
                            @if ($reviewer->active)
                                <form class="inline" method="POST" action="{{ route('reviewers.deactivate', $reviewer) }}">
                                    @csrf
                                    <button type="submit" class="button danger">Deactivate</button>
                                </form>
                            @else
                                <form class="inline" method="POST" action="{{ route('reviewers.activate', $reviewer) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">Reactivate</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Assign deliverables to reviewers</h2>
        @if ($unassigned->isEmpty())
            <p class="muted">Every paid deliverable already has a named reviewer.</p>
        @else
            <table>
                <thead><tr><th>Deliverable</th><th>Assign to</th></tr></thead>
                <tbody>
                    @foreach ($unassigned as $deliverable)
                        <tr>
                            <td><a href="{{ route('deliverables.show', $deliverable) }}">{{ $deliverable->title }}</a></td>
                            <td>
                                <form method="POST" action="{{ route('deliverables.assign', $deliverable) }}">
                                    @csrf
                                    <select name="reviewer_id" required>
                                        @foreach ($reviewers->where('active', true) as $reviewer)
                                            <option value="{{ $reviewer->id }}">{{ $reviewer->name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="button">Assign</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
