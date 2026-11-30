@extends('layouts.app')

@section('title', 'Marketplace')

@section('content')
    <div class="card">
        <h2>Marketplace</h2>
        <form method="GET" action="{{ route('marketplace') }}" class="row">
            <label for="badge">Badge</label>
            <select id="badge" name="badge">
                <option value="">Any badge</option>
                @foreach ($badges as $option)
                    <option value="{{ $option }}" {{ $badge === $option ? 'selected' : '' }}>{{ $option }}</option>
                @endforeach
            </select>
            <label for="max_price">Max price ($)</label>
            <input type="number" id="max_price" name="max_price" min="1" value="{{ old('max_price', $maxPrice) }}">
            <button type="submit" class="button secondary">Filter</button>
        </form>
    </div>

    @if ($artifacts->isEmpty())
        <div class="card">
            <p>No artifacts match that filter.</p>
            <p class="muted"><a href="{{ route('marketplace') }}">Clear the filters</a>.</p>
        </div>
    @else
        <div class="card">
            <table>
                <thead>
                    <tr><th>Artifact</th><th>Creator</th><th>Price</th><th>Score</th><th>Badge</th></tr>
                </thead>
                <tbody>
                    @foreach ($artifacts as $artifact)
                        <tr>
                            <td><a href="{{ route('artifacts.show', $artifact) }}">{{ $artifact->title }}</a></td>
                            <td>{{ $artifact->creator?->name ?? 'unconfirmed creator' }}</td>
                            <td>{{ $artifact->priceDollars() }}</td>
                            <td>{{ $artifact->score()?->score ?? 0 }}</td>
                            <td><span class="badge {{ $artifact->score()?->badgeClass() ?? 'none' }}">{{ $artifact->score()?->badge ?? 'Not enough proof' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
