@extends('layouts.app')

@section('title', 'Tool registry')

@section('content')
    <h1>Tool registry</h1>
    <p class="muted">Ranking rule: <span class="mono">{{ $formula }}</span>. Every save recomputes
        the total, so the dashboard order is always the stored order.</p>

    <div class="card">
        <h2>Add a tool</h2>
        <form method="POST" action="{{ route('tools.store') }}">
            @csrf
            <label for="name">Tool name</label>
            <input type="text" id="name" name="name" placeholder="Freelancer invoice late-fee calculator">

            <label for="intent_score">Search intent (0–3)</label>
            <input type="number" id="intent_score" name="intent_score" min="0" max="3" value="1">

            <label for="conversion_score">Conversion potential (0–3)</label>
            <input type="number" id="conversion_score" name="conversion_score" min="0" max="3" value="1">

            <label for="ease_score">Ease to build (0–3)</label>
            <input type="number" id="ease_score" name="ease_score" min="0" max="3" value="1">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save tool</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Ranked tools</h2>
        <form method="GET" action="{{ route('tools') }}" class="row">
            <label for="min_total" style="margin:0;">Filter by total score</label>
            <input type="number" id="min_total" name="min_total" min="0" max="9" value="{{ $minTotal ?? '' }}">
            <button type="submit" class="button secondary">Filter</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tool</th>
                    <th>Intent</th>
                    <th>Conversion</th>
                    <th>Ease</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tools as $index => $tool)
                    <tr>
                        <td class="rank">{{ $index + 1 }}</td>
                        <td>{{ $tool->name }}</td>
                        <td class="number">{{ $tool->intent_score }}</td>
                        <td class="number">{{ $tool->conversion_score }}</td>
                        <td class="number">{{ $tool->ease_score }}</td>
                        <td class="number score">{{ $tool->total_score }}</td>
                        <td>{{ $tool->status }}</td>
                        <td>
                            <a href="{{ route('tools.edit', $tool->id) }}">Edit</a>
                            <form class="inline" method="POST" action="{{ route('tools.delete', $tool->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
