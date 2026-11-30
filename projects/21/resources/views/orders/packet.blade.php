@extends('layouts.app')

@section('title', 'Provenance packet')

@section('content')
    <div class="card">
        <h2>Handmark provenance packet</h2>
        <p class="label">Order {{ $order->id }} · {{ $order->status }} · {{ $order->amountDollars() }}</p>
        <p><strong>{{ $artifact?->title ?? 'Artifact withdrawn' }}</strong> — {{ $artifact?->description }}</p>
        <p>Made by {{ $creator?->name ?? 'unconfirmed creator' }}{{ $creator && ! $creator->confirmed ? ' (pending confirmation)' : '' }}. {{ $creator?->situation }}</p>
    </div>

    <div class="card">
        <h2>Proof on file</h2>
        <table>
            <thead><tr><th>Signal</th><th>Evidence</th></tr></thead>
            <tbody>
                @foreach ($signals as $signal)
                    <tr>
                        <td>{{ ucfirst(str_replace('_', ' ', $signal->signal_type)) }}</td>
                        <td>{{ $signal->evidence_text }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="row" style="margin-top: 12px;">
            <span class="score">{{ $score?->score ?? 0 }}</span>
            <span class="badge {{ $score?->badgeClass() ?? 'none' }}">{{ $score?->badge ?? 'Not enough proof' }}</span>
        </div>
    </div>

    @if ($certificate)
        <div class="card">
            <h2>{{ $certificate->title }}</h2>
            <pre style="white-space: pre-wrap;">{{ $certificate->body }}</pre>
        </div>
    @endif

    <div class="row">
        <button type="button" class="button secondary" onclick="window.print()">Print this packet</button>
        <a class="button secondary" href="{{ route('orders.show', $order) }}">Back to the order</a>
    </div>

    <style>
        @media print {
            header, footer, nav { display: none; }
            body { background: #fff; }
            .button { display: none; }
        }
    </style>
@endsection
