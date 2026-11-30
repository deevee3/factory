@extends('layouts.app')

@section('title', 'Org dashboard')

@section('content')
    <div class="card">
        <h1>{{ $org->name }} dashboard <span class="anchor-line" aria-hidden="true"></span></h1>
        <p class="muted">
            License: {{ $org->license_status }} ·
            Clients: {{ $clientCount }}{{ $maxClients ? ' of a pilot limit of ' . $maxClients : '' }} ·
            Completed anchors: {{ $completedCount }}
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button" href="{{ route('clients.index') }}">{{ $clientCount }} clients</a>
            <a class="button secondary" href="{{ route('report.index') }}">Staff report</a>
            @if (auth()->user()->isAdmin())
                <a class="button secondary" href="{{ route('billing') }}">Billing</a>
            @endif
        </div>
    </div>

    <div class="card">
        <h2>Next actions in this org</h2>
        @if ($nextActions->isEmpty())
            <p class="muted">No anchors yet. Add a client and open their anchor workspace.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Anchor</th>
                        <th>Next action</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($nextActions as $row)
                        <tr>
                            <td><a href="{{ route('clients.show', $row['client']) }}">{{ $row['client']->display_name }}</a></td>
                            <td>{{ $row['anchor']->anchor_text }}</td>
                            <td>{{ $row['action']->action_text }}</td>
                            <td>
                                <span class="badge {{ $row['anchor']->isCompleted() ? 'done' : '' }}">
                                    {{ $row['anchor']->isCompleted() ? 'completed' : 'open' }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Org resources</h2>
        @if ($resources->isEmpty())
            <p class="muted">No resources published yet. Add them under Resources.</p>
        @else
            <ul>
                @foreach ($resources as $resource)
                    <li>
                        {{ $resource->title }}
                        @if ($resource->url)
                            · <a href="{{ $resource->url }}">{{ $resource->url }}</a>
                        @endif
                        @if ($org->isPaid() && $resource->referral_path)
                            <span class="badge done">referral: {{ $resource->referral_path }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
