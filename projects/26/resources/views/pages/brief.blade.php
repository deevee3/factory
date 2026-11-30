@extends('layouts.app')

@section('title', 'Build brief')

@section('content')
    <div class="card">
        <h2>Build brief</h2>
        <p class="muted">Describe the service in a few sentences. PlainPage turns it into a plain page draft you can edit and publish.</p>
        <form method="POST" action="{{ route('brief.generate') }}">
            @csrf
            <label for="brief">Service description</label>
            <textarea id="brief" name="brief" rows="6" required>{{ old('brief') }}</textarea>
            <div class="row">
                <button type="submit" class="button">Generate</button>
            </div>
        </form>
        @if ($template)
            <p class="muted">Template used: "{{ $template->title }}"</p>
        @endif
    </div>
@endsection
