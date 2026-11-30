@extends('layouts.app')

@section('title', 'New task')

@section('content')
    <div class="card">
        <h1>New task</h1>
        <p class="muted">Tell us who to call and what you want. The task is saved as a draft;
            it goes into the queue when you submit it and you have a call credit.</p>

        @include('tasks.form', [
            'action' => route('tasks.store'),
            'method' => 'POST',
            'submitLabel' => 'Create task',
            'cancelUrl' => route('dashboard'),
        ])
    </div>
@endsection
