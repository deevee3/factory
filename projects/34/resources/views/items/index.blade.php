@extends('layouts.app')

@section('title', 'Item lookup')

@section('content')
    <div class="card">
        <h1>Look up a food, product, or habit</h1>
        <p class="muted">
            The score comes from the stored rules and keyword map: +1 for
            ultra-processed, additives, plastic packaging, plastic exposure,
            high sugar, or inflammatory ingredients.
        </p>

        <form method="GET" action="{{ route('items.index') }}" class="row" style="margin-top: 12px;">
            <input type="text" name="q" value="{{ $query }}" placeholder="e.g. breakfast cereal">
            <button type="submit" class="button">Search</button>
        </form>

        <form method="POST" action="{{ route('items.store') }}" style="margin-top: 14px;">
            @csrf
            <label for="name">Add something not in the database</label>
            <input type="text" id="name" name="name" placeholder="e.g. frozen waffles">
            <div class="row" style="margin-top: 8px;">
                <button type="submit" class="button secondary">Add item</button>
            </div>
        </form>
    </div>

    @if ($query !== '')
        @if ($analysis !== null)
            <div class="card">
                <h2>“{{ $query }}” isn't in the database yet</h2>
                <p>
                    Score <span class="number">{{ $analysis['score'] }}</span>
                    <span class="badge {{ $analysis['band'] }}">{{ $analysis['band_label'] }}</span>
                </p>
                <p class="muted">
                    {{ $analysis['flags'] === []
                        ? 'No keyword rules matched.'
                        : 'Flags: ' . implode(', ', $analysis['flags']) }}
                </p>
                <p>{{ $analysis['concern_text'] }}</p>
                <p class="muted">Suggested swap: {{ $analysis['safer_swap'] }}</p>
                <form method="POST" action="{{ route('items.store') }}" class="row" style="margin-top: 10px;">
                    @csrf
                    <input type="hidden" name="name" value="{{ $query }}">
                    <button type="submit" class="button">Add “{{ $query }}” to the database</button>
                </form>
            </div>
        @elseif ($results->isEmpty())
            <div class="card">
                <p class="muted">Nothing matched “{{ $query }}”. Try another word, or add it above.</p>
            </div>
        @else
            <div class="card">
                <h2>Matches for “{{ $query }}”</h2>
                <table>
                    <thead>
                        <tr><th>Item</th><th>Flags</th><th>Score</th><th>Band</th><th>Safer swap</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($results as $row)
                            <tr>
                                <td><a href="{{ route('items.show', $row['item']) }}">{{ $row['item']->name }}</a></td>
                                <td>{{ implode(', ', $row['analysis']['flags']) ?: 'none' }}</td>
                                <td class="number">{{ $row['analysis']['score'] }}</td>
                                <td><span class="badge {{ $row['analysis']['band'] }}">{{ $row['analysis']['band_label'] }}</span></td>
                                <td>{{ $row['analysis']['safer_swap'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @else
        <div class="card">
            <h2>Sample items to start with</h2>
            <table>
                <thead>
                    <tr><th>Item</th><th>Flags</th><th>Score</th><th>Safer swap</th></tr>
                </thead>
                <tbody>
                    @foreach ($samples as $sample)
                        <tr>
                            <td><a href="{{ route('items.show', $sample) }}">{{ $sample->name }}</a></td>
                            <td>{{ implode(', ', $sample->flags()) }}</td>
                            <td class="number">{{ $sample->score }}</td>
                            <td>{{ $sample->safer_swap }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if (! $user->isPaid())
                <p class="note">
                    The free plan shows the sample items. The Pilot plan opens the
                    full {{ \App\Models\Item::count() }}-item database.
                </p>
            @endif
        </div>
    @endif
@endsection
