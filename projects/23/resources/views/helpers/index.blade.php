@extends('layouts.app')

@section('title', 'Helpers')

@section('content')
    <div class="card">
        <h2>Add a helper</h2>
        <form method="POST" action="{{ route('helpers.store') }}">
            @csrf

            <label for="name">Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required>

            <label for="role">Role</label>
            <input type="text" id="role" name="role" value="{{ old('role') }}" placeholder="Daughter, neighbour, carer">

            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}">

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save helper</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Family helpers</h2>
        @if ($helpers->isEmpty())
            <p class="muted">No helpers yet. Add the people who share the caregiving.</p>
        @else
            <ul class="care-list">
                @foreach ($helpers as $helper)
                    <li>
                        <strong>{{ $helper->name }}</strong>
                        <span class="muted">
                            — {{ $helper->role ?? 'helper' }}
                            {{ $helper->email ? ' · ' . $helper->email : '' }}
                            · {{ $helper->tasks()->count() }} task(s) assigned
                        </span>
                        <div class="row" style="margin-top: 6px;">
                            <a class="button secondary" href="{{ route('tasks') }}">Assign tasks</a>
                            <form class="inline" method="POST" action="{{ route('helpers.destroy', $helper) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="button danger">Remove</button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
