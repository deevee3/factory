@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="card">
        <h2>{{ $user->name }}</h2>
        <p class="muted">{{ $user->email }} — plan: {{ $plan }}</p>
        <div class="row">
            <form method="POST" action="{{ route('pages.create') }}">
                @csrf
                <button type="submit" class="button">New page</button>
            </form>
            @if ($user->isPaid())
                <a class="button secondary" href="{{ route('brief') }}">Build brief</a>
            @endif
            <a class="button secondary" href="{{ route('rules') }}">Rules</a>
            <a class="button secondary" href="{{ route('billing') }}">Billing</a>
        </div>
    </div>

    <div class="card">
        <h2>Your pages</h2>
        @if ($pages->count() === 0)
            <p class="muted">No pages yet. "New page" creates a draft.</p>
        @else
            <table>
                <tr><th>Title</th><th>Status</th><th>Views</th><th>Contact clicks</th><th></th></tr>
                @foreach ($pages as $item)
                    <tr>
                        <td>{{ $item['page']->title }}</td>
                        <td>{{ $item['page']->status }}</td>
                        <td>{{ $item['views'] }}</td>
                        <td>{{ $item['clicks'] }}</td>
                        <td>
                            <a href="{{ route('pages.edit', $item['page']->id) }}">Edit</a>
                            @if ($item['page']->isPublished())
                                <a href="{{ route('page.public', $item['page']->slug) }}">View</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </table>
        @endif
    </div>
@endsection
