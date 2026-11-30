@extends('layouts.app')

@section('title', 'Client list')

@section('content')
    <div class="card">
        <h1>Clients</h1>
        <p class="muted">
            {{ $org->name }} · {{ $clients->count() }} shown
            @if ($maxClients)
                · pilot limit {{ $maxClients }} clients
            @endif
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('clients.index', ['status' => 'all']) }}">All</a>
            <a class="button secondary" href="{{ route('clients.index', ['status' => 'completed']) }}">Completed</a>
            <a class="button secondary" href="{{ route('clients.index', ['status' => 'incomplete']) }}">Not completed</a>
        </div>
    </div>

    <div class="card">
        <h2>Add a client and send an invite</h2>
        <form method="POST" action="{{ route('clients.store') }}">
            @csrf
            <label for="display_name">Display name</label>
            <input type="text" id="display_name" name="display_name" required>
            <label for="email">Email for the WorkOS sign-in link</label>
            <input type="email" id="email" name="email" required>
            <label for="housing_situation">Current housing situation</label>
            <input type="text" id="housing_situation" name="housing_situation">
            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Add client and send invite</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Client list</h2>
        @if ($clients->isEmpty())
            <p class="muted">No clients match this filter yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Account</th>
                        <th>Anchor</th>
                        <th>Completed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($clients as $client)
                        <tr>
                            <td><a href="{{ route('clients.show', $client) }}">{{ $client->display_name }}</a></td>
                            <td>{{ $client->status }}</td>
                            <td>{{ $client->activeAnchor()?->anchor_text ?? 'none yet' }}</td>
                            <td>
                                <span class="badge {{ $client->hasCompleted() ? 'done' : '' }}">
                                    {{ $client->hasCompleted() ? 'yes' : 'no' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
