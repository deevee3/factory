@extends('layouts.app')

@section('title', 'Brief builder')

@section('content')
    <div class="card">
        <h2>Build a brief pack</h2>
        <p class="muted">Pick the product and the winning creative. The rule library generates the variations;
            your plan unlocks {{ $limits->max_variations }} variations per pack.</p>

        <form method="POST" action="{{ route('briefs.generate') }}">
            @csrf

            <label for="product_id">Product</label>
            <select id="product_id" name="product_id">
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} — ${{ number_format((float) $product->price, 2) }}</option>
                @endforeach
            </select>

            <label for="winner_id">Winning creative</label>
            <select id="winner_id" name="winner_id">
                @foreach ($winners as $winner)
                    <option value="{{ $winner->id }}" {{ $winner->winner_id === $defaultWinnerId ? 'selected' : '' }}>
                        {{ $winner->winner_id }} — “{{ $winner->hook }}” ({{ $winner->format }})
                    </option>
                @endforeach
            </select>

            <label for="target_count">Variations</label>
            <select id="target_count" name="target_count">
                @foreach ([5, 20, 100] as $count)
                    <option value="{{ $count }}" {{ min($count, $limits->max_variations) === $count ? 'selected' : '' }}>{{ $count }}</option>
                @endforeach
            </select>
            <p class="muted">The plan caps this at {{ $limits->max_variations }}; asking for more returns a clear error.</p>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Generate</button>
                <a class="button secondary" href="{{ route('rules') }}">Edit the rules</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Products</h2>
        <table>
            <thead><tr><th>Product</th><th>Price</th><th>Status</th><th>Owner</th></tr></thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td class="mono">${{ number_format((float) $product->price, 2) }}</td>
                        <td>{{ $product->status }}</td>
                        <td class="muted">{{ $product->user_id ? 'yours' : 'seeded' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <form method="POST" action="{{ route('products.store') }}">
            @csrf
            <label for="product_name">Add a product (one per ad account on your plan)</label>
            <input type="text" id="product_name" name="name" value="{{ old('name', 'Reynard\'s 30-Day Ruck Reset') }}" required>
            <label for="product_price">Price</label>
            <input type="number" id="product_price" name="price" min="0" step="0.01" value="{{ old('price', 19) }}">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button secondary">Save product</button>
            </div>
        </form>
    </div>
@endsection
