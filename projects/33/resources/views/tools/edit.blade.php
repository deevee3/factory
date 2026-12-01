@extends('layouts.app')

@section('title', 'Edit tool')

@section('content')
    <h1>Edit: {{ $tool->name }}</h1>
    <p class="muted">Ranking rule: <span class="mono">{{ $formula }}</span></p>

    <div class="card">
        <form method="POST" action="{{ route('tools.update', $tool->id) }}">
            @csrf
            @method('PUT')

            <label for="name">Tool name</label>
            <input type="text" id="name" name="name" value="{{ $tool->name }}">

            <label for="intent_score">Search intent (0–3)</label>
            <input type="number" id="intent_score" name="intent_score" min="0" max="3" value="{{ $tool->intent_score }}">

            <label for="conversion_score">Conversion potential (0–3)</label>
            <input type="number" id="conversion_score" name="conversion_score" min="0" max="3" value="{{ $tool->conversion_score }}">

            <label for="ease_score">Ease to build (0–3)</label>
            <input type="number" id="ease_score" name="ease_score" min="0" max="3" value="{{ $tool->ease_score }}">

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="live" {{ $tool->status === 'live' ? 'selected' : '' }}>live</option>
                <option value="draft" {{ $tool->status === 'draft' ? 'selected' : '' }}>draft</option>
            </select>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save</button>
                <span class="muted">Current total: <span class="number">{{ $tool->total_score }}</span></span>
            </div>
        </form>

        <form method="POST" action="{{ route('tools.delete', $tool->id) }}" style="margin-top: 12px;">
            @csrf
            @method('DELETE')
            <button type="submit" class="button danger">Delete tool</button>
        </form>
    </div>
@endsection
