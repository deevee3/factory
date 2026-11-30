@extends('layouts.app')

@section('title', 'Audit history')

@section('content')
    <div class="card">
        <h2>Audit history: “{{ $audit->name }}”</h2>
        <p class="muted">
            Every Ask / Why / Forget event and every change to this audit, newest first.
            <a href="{{ route('audits.report', $audit) }}">Audit report</a>
        </p>
    </div>

    <div class="card">
        @if ($trail)
            <ul class="events">
                @foreach ($trail as $item)
                    <li>
                        {{ $item['at']->format('Y-m-d H:i') }}
                        — {{ $item['text'] }}
                        @if ($item['detail'])
                            <span class="badge {{ $item['type'] === 'detail_removed' ? 'removed' : 'active' }}">{{ $item['detail'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="muted">Nothing has happened in this audit yet.</p>
        @endif
    </div>
@endsection
