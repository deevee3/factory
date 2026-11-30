@extends('layouts.app')

@section('title', 'Edit task')

@section('content')
    <div class="card">
        <h1>Edit task #{{ $task->id }}</h1>
        <p class="muted">Update the details an agent needs — the phone number in particular,
            since a task without one cannot be assigned.</p>

        @include('tasks.form', [
            'action' => route('tasks.update', $task),
            'method' => 'PUT',
            'submitLabel' => 'Save changes',
            'cancelUrl' => route('tasks.show', $task),
        ])
    </div>
@endsection
