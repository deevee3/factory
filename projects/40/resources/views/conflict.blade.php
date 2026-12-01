@extends('layouts.app')

@section('title', 'Conflict mode')

@section('content')
    <div class="card">
        <h2>Conflict mode</h2>
        <p class="muted">Write the issue, what each of you needs, and one next step. The app scores the
            wording against the stored keyword map and fills the conflict template.</p>

        <form method="POST" action="{{ route('conflict.store') }}">
            @csrf

            <label for="issue_text">Issue</label>
            <textarea id="issue_text" name="issue_text" required placeholder="You never help with the kids."></textarea>

            <label for="partner_a_need">What {{ $couple->partner_a_name }} needs</label>
            <input type="text" id="partner_a_need" name="partner_a_need" value="{{ old('partner_a_need') }}">

            <label for="partner_b_need">What {{ $couple->partner_b_name }} needs</label>
            <input type="text" id="partner_b_need" name="partner_b_need" value="{{ old('partner_b_need') }}">

            <label for="next_step">One next step</label>
            <input type="text" id="next_step" name="next_step" value="{{ old('next_step') }}">

            <div class="row" style="margin-top: 16px;">
                <button type="submit" class="button">Submit</button>
                <a class="button secondary" href="{{ route('dashboard') }}">Back</a>
            </div>
        </form>
    </div>

    @if ($template)
        <div class="card summary">
            <h2>Conflict template</h2>
            <p class="muted">Keyword hits in this entry: {{ $hits ? implode(', ', $hits) : 'none of the watched keywords' }}</p>
            @foreach ($template as $heading => $value)
                <p><strong>{{ $heading }}:</strong> {{ $value ?: 'Not written yet.' }}</p>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Recent conflicts</h2>
        @if ($conflicts->isEmpty())
            <p class="muted">Nothing logged yet.</p>
        @else
            <table>
                <tr><th>When</th><th>Issue</th><th>Next step</th></tr>
                @foreach ($conflicts as $conflict)
                    <tr>
                        <td>{{ $conflict->created_at }}</td>
                        <td>{{ $conflict->issue_text }}</td>
                        <td>{{ $conflict->next_step ?: '—' }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
        <p class="muted">
            Watched keywords: {{ $keywords->pluck('keyword')->join(', ') }}
            ({{ $keywords->pluck('risk_type')->join(', ') }})
        </p>
    </div>
@endsection
