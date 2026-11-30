@extends('layouts.app')

@section('title', 'Org profile')

@section('content')
    <div class="card">
        <h1>{{ $org->name }}</h1>
        <p class="muted">
            Contact: {{ $org->contact_email }} ·
            License: {{ $org->license_status }} ·
            Clients: {{ $org->clients()->count() }}
        </p>
    </div>

    <div class="card">
        <h2>Contact details and pilot limits</h2>
        <form method="POST" action="{{ route('org.update') }}">
            @csrf
            <label for="name">Organization name</label>
            <input type="text" id="name" name="name" value="{{ $org->name }}" required>

            <label for="contact_email">Contact email</label>
            <input type="email" id="contact_email" name="contact_email" value="{{ $org->contact_email }}" required>

            @if (! $org->isPaid())
                <label for="max_clients">Pilot client limit (max {{ $limit?->max_clients ?? 20 }})</label>
                <input type="number" id="max_clients" name="max_clients"
                       value="{{ $limit?->max_clients ?? 20 }}" min="1" max="20">
                <p class="muted">
                    {{ $limit?->expires_at ? 'Pilot access runs through ' . $limit->expires_at->format('M j, Y') : 'No pilot expiry recorded.' }}
                </p>
            @else
                <p class="muted">This org holds a paid Org License, so there is no client limit.</p>
            @endif

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save org profile</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Resource links</h2>
        @if ($resources->isEmpty())
            <p class="muted">No resources added yet. Add them under Resources.</p>
        @else
            <ul>
                @foreach ($resources as $resource)
                    <li>{{ $resource->title }} — {{ $resource->url ?: 'no link' }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
