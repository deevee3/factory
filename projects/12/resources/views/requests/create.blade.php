@extends('layouts.app')

@section('title', 'Spend request')

@section('content')
    <div class="card">
        <h1>Agent spend request</h1>
        <p class="muted">The engine scores this against your team's rules before any money moves.</p>

        <form method="POST" action="{{ route('requests.store') }}" id="request-form">
            @csrf
            <label for="amount">Amount
                <input type="number" id="amount" name="amount" min="0.01" step="0.01" value="{{ old('amount', '50') }}">
            </label>
            <label for="merchant">Merchant
                <input type="text" id="merchant" name="merchant" value="{{ old('merchant', '') }}">
            </label>
            <label for="merchant_category">Merchant category
                <select id="merchant_category" name="merchant_category">
                    @foreach ($categories as $category)
                        <option value="{{ $category->name }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
            <label for="purpose">Purpose
                <input type="text" id="purpose" name="purpose" value="{{ old('purpose', '') }}">
            </label>
            <label for="card_id">Card
                <select id="card_id" name="card_id">
                    @foreach ($cards as $card)
                        <option value="{{ $card->card_id }}">{{ $card->card_id }} (${{ number_format($card->remaining_budget, 2) }} left)</option>
                    @endforeach
                </select>
            </label>
            <label for="context">Context
                <input type="text" id="context" name="context" value="{{ old('context', '') }}">
            </label>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Submit</button>
                <button type="button" class="button secondary" id="clear-form">Clear form</button>
            </div>
        </form>
        <p class="muted">Clear resets the fields; nothing is stored until you submit.</p>
    </div>

    <script>
        document.getElementById('clear-form').addEventListener('click', function () {
            document.getElementById('request-form').reset();
        });
    </script>
@endsection
