@extends('layouts.app')

@section('title', 'Org resources')

@section('content')
    <div class="card">
        <h1>Org resources</h1>
        <p class="muted">
            {{ $org->name }} · {{ $resources->count() }} resources.
            {{ $org->isPaid() ? 'Org License is paid, so referral paths are published.' : 'Pilot org: referral paths appear with an Org License.' }}
        </p>
    </div>

    @if (auth()->user()->isStaff())
        <div class="card">
            <h2>Add a resource</h2>
            <form method="POST" action="{{ route('resources.store') }}">
                @csrf
                <label for="title">Title</label>
                <input type="text" id="title" name="title" required>
                <label for="description">Description</label>
                <input type="text" id="description" name="description">
                <label for="url">URL</label>
                <input type="url" id="url" name="url">
                <label for="referral_path">Referral path</label>
                <input type="text" id="referral_path" name="referral_path">
                <div class="row" style="margin-top: 14px;">
                    <button type="submit" class="button">Publish resource</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <h2>Published resources</h2>
        @if ($resources->isEmpty())
            <p class="muted">No resources yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Link</th>
                        <th>Referral path</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($resources as $resource)
                        <tr>
                            <td>{{ $resource->title }}</td>
                            <td>{{ $resource->url ?: '—' }}</td>
                            <td>{{ $org->isPaid() ? ($resource->referral_path ?: '—') : 'Org License required' }}</td>
                            <td>
                                <span class="badge {{ $resource->published_at ? 'done' : '' }}">
                                    {{ $resource->published_at ? 'published' : 'draft' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
