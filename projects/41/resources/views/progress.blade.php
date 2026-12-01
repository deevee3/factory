@extends('layouts.app')

@section('title', 'Progress review')

@section('content')
    <div class="card">
        <h2>Progress: {{ $plan->expense->expense_name }}</h2>
        <p class="number">
            Progress score <strong>{{ $plan->progressScore() }}</strong>
            · <span class="muted">{{ $plan->actions->where('done', true)->count() }} of {{ $plan->actions->count() }}
            checklist steps done</span>
        </p>
        <div class="progress"><span style="width: {{ $plan->progressScore() }}%"></span></div>
        <p class="muted">Estimate: ${{ number_format($plan->estimated_equity, 0) }} of equity after 12 months.</p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('plan', $plan) }}">Back to the plan</a>
        </div>
    </div>

    <div class="card">
        <h2>Monthly reviews</h2>

        @if (auth()->user()->isPaid())
            <form method="POST" action="{{ route('progress.store', $plan) }}">
                @csrf
                <label for="month_number">Month (1–12)</label>
                <input type="number" id="month_number" name="month_number" min="1" max="12" value="{{ old('month_number', $reviews->count() + 1) }}" required>

                <label for="notes">What happened this month</label>
                <textarea id="notes" name="notes" rows="4" required>{{ old('notes') }}</textarea>

                <div class="row" style="margin-top: 12px;">
                    <button type="submit" class="button">Save review</button>
                </div>
            </form>
        @else
            <p class="muted">
                The monthly review template is part of the $29 Ownership Plan.
                <a href="{{ route('billing') }}">Unlock it</a> to record progress month by month.
            </p>
        @endif

        @if ($reviews->count())
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th>Score snapshot</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reviews as $review)
                        <tr>
                            <td class="number">month {{ $review->month_number }}</td>
                            <td class="number">{{ $review->score_snapshot }}</td>
                            <td>{{ $review->notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No reviews recorded yet.</p>
        @endif
    </div>
@endsection
