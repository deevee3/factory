@extends('layouts.app')

@section('title', 'Catalog')

@section('content')
    <h1>Catalog</h1>
    <p class="muted">One-time licenses. Buy it, download it, keep it.</p>

    <div class="grid">
        @foreach ($products as $product)
            <div class="card">
                <span class="label">{{ $product->kind === 'pilot' ? 'Pilot' : 'Starter pack' }}</span>
                <h2><a href="{{ route('product.show', $product->slug) }}">{{ $product->name }}</a></h2>
                <p class="price">{{ $product->priceFormatted() }} — one time</p>
                <p>{{ $product->description }}</p>
                <p class="muted">
                    Included tools:
                    @foreach ($product->tools as $tool)
                        {{ $tool->tool_name }}{{ $loop->last ? '' : ', ' }}
                    @endforeach
                </p>
                <p class="label">{{ $trustLabel }}</p>
                <div class="row" style="margin-top:12px">
                    <a class="button" href="{{ route('product.show', $product->slug) }}">Buy</a>
                </div>
            </div>
        @endforeach

        @if ($products->isEmpty())
            <div class="card">
                <p>No products are published yet. An admin can add them in the admin catalog.</p>
            </div>
        @endif
    </div>
@endsection
