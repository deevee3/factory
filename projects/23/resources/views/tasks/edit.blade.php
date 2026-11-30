@extends('layouts.app')

@section('title', 'Edit task')

@section('content')
    <div class="card">
        <h2>Edit: {{ $task->title }}</h2>
        <form method="POST" action="{{ route('tasks.update', $task) }}">
            @csrf
            @method('PUT')

            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $task->title) }}" required>

            <label for="due_date">Due date</label>
            <input type="date" id="due_date" name="due_date" value="{{ old('due_date', $task->due_date->toDateString()) }}" required>

            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">Auto-classify from the title</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" {{ old('category', $task->category) === $category ? 'selected' : '' }}>{{ $category }}</option>
                @endforeach
            </select>

            <label for="assigned_helper_id">Helper</label>
            <select id="assigned_helper_id" name="assigned_helper_id">
                <option value="">Nobody yet</option>
                @foreach ($helpers as $helper)
                    <option value="{{ $helper->id }}" {{ (int) old('assigned_helper_id', $task->assigned_helper_id) === $helper->id ? 'selected' : '' }}>{{ $helper->name }}</option>
                @endforeach
            </select>

            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="open" {{ old('status', $task->status) === 'open' ? 'selected' : '' }}>Open</option>
                <option value="done" {{ old('status', $task->status) === 'done' ? 'selected' : '' }}>Done</option>
            </select>

            <label for="notes">Notes</label>
            <textarea id="notes" name="notes" rows="3">{{ old('notes', $task->notes) }}</textarea>

            <div class="row" style="margin-top: 14px;">
                <button type="submit" class="button">Save changes</button>
                <a class="button secondary" href="{{ route('tasks') }}">Back to tasks</a>
            </div>
        </form>
    </div>
@endsection
