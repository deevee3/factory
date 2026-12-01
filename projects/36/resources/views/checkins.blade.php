@extends('layouts.app')

@section('title', 'Monthly check-in')

@section('content')
    <div class="card">
        <h1>Monthly check-in</h1>
        <p class="muted">Monthly subscribers submit a progress summary and a next action each month.</p>

        @if ($reminder)
            <p>Check-in for {{ $reminder->month }} is <strong>{{ $reminder->status }}</strong>,
                due {{ $reminder->due_date->toDateString() }}.</p>
        @endif

        @if ($monthly)
            <form method="POST" action="{{ route('checkins.store') }}">
                @csrf
                <label for="month">Month (YYYY-MM)</label>
                <input type="text" id="month" name="month" value="{{ old('month', $month) }}" required>

                <label for="progress_summary">Progress summary</label>
                <textarea id="progress_summary" name="progress_summary" required>{{ old('progress_summary') }}</textarea>

                <label for="next_action">Next action</label>
                <input type="text" id="next_action" name="next_action" value="{{ old('next_action') }}" required>

                <div class="row" style="margin-top: 14px;">
                    <button type="submit" class="button">Save check-in</button>
                </div>
            </form>
        @else
            <p class="muted">The monthly check-in is part of the $29/mo plan.
                <a href="{{ route('billing') }}">See plans</a>.</p>
            <p class="muted">If you just subscribed and the unlock is not visible yet, the Stripe webhook
                at <code>{{ config('second_act.webhook_path') }}</code> has to confirm the subscription.
                Check <code>STRIPE_WEBHOOK_SECRET</code> in <code>.env</code> and the Stripe event log.</p>
        @endif
    </div>

    @if ($checkins->isNotEmpty())
        <div class="card">
            <h2>Check-in history</h2>
            <table>
                <thead><tr><th>Month</th><th>Progress</th><th>Next action</th><th>Submitted</th></tr></thead>
                <tbody>
                    @foreach ($checkins as $checkin)
                        <tr>
                            <td>{{ $checkin->month }}</td>
                            <td>{{ $checkin->progress_summary }}</td>
                            <td>{{ $checkin->next_action }}</td>
                            <td>{{ $checkin->submitted_at?->toDateString() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
