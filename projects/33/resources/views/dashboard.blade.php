@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1>Dashboard</h1>
    <p class="muted">Signed in as <span class="mono">{{ $user->email }}</span> — plan
        <span class="badge paid">{{ $user->planName() }}</span>.</p>

    <div class="card">
        <h2>Template pack</h2>
        @if ($templateOrder)
            <p>Unlocked. <a href="{{ route('templates') }}">Download the files</a>.</p>
        @else
            <p class="muted">Not unlocked. Run the calculator, then buy the pack for
                <span class="number">$19</span>.</p>
            <div class="row" style="margin-top: 10px;">
                <form class="inline" method="POST" action="{{ route('templates.buy') }}">
                    @csrf
                    <button type="submit" class="button">Buy template</button>
                </form>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Rate review</h2>
        @if ($review)
            <p>Status: <span class="badge {{ $review->status }}">{{ $review->status }}</span>
                @if ($review->slot)
                    — <span class="mono">{{ $review->slot->date->format('Y-m-d') }} {{ $review->slot->time }}</span>
                @endif
            </p>
            @if ($review->notes)
                <p class="muted">{{ $review->notes }}</p>
            @endif
        @else
            <p class="muted">No booking. <span class="number">$126</span> buys one hour, and
                <span class="number">{{ $openSlots }}</span> slot(s) are open.</p>
            <div class="row" style="margin-top: 10px;">
                <a class="button" href="{{ route('review') }}">Book a review</a>
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Saved calculations</h2>
        @if ($calculations->count())
            <table>
                <thead>
                    <tr>
                        <th>Project</th>
                        <th>Value</th>
                        <th>Expenses</th>
                        <th>Profit</th>
                        <th>Hours</th>
                        <th>Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($calculations as $calc)
                        <tr>
                            <td class="mono">#{{ $calc->id }}</td>
                            <td class="number">${{ number_format($calc->project_value, 2) }}</td>
                            <td class="number">${{ number_format($calc->expenses, 2) }}</td>
                            <td class="number">${{ number_format($calc->target_profit, 2) }}</td>
                            <td class="number">{{ $calc->estimated_hours }}</td>
                            <td class="number score">
                                {{ $calc->hourly_rate === null ? 'invalid' : '$'.number_format($calc->hourly_rate, 2).'/hr' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No saved calculations yet — run the calculator and results land here.</p>
        @endif
    </div>

    <div class="card">
        <h2>Tool registry</h2>
        <table>
            <thead>
                <tr>
                    <th>Tool</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($tools as $tool)
                    <tr>
                        <td>{{ $tool->name }}</td>
                        <td class="number score">{{ $tool->total_score }}</td>
                        <td>{{ $tool->status }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 10px;">
            <a class="button secondary" href="{{ route('tools') }}">Manage the registry</a>
        </div>
    </div>
@endsection
