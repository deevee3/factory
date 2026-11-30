@extends('layouts.app')

@section('title', 'Admin catalog')

@section('content')
    <h1>Admin catalog</h1>
    <p class="muted">Add, edit, publish, and attach installer files. Every change is written to the audit trail.</p>

    <div class="card">
        <h2>Add a product</h2>
        <form method="POST" action="{{ route('admin.catalog.store') }}">
            @csrf
            <label for="name">Name</label>
            <input type="text" id="name" name="name" required>

            <label for="kind">Kind</label>
            <input type="text" id="kind" name="kind" value="starter_pack" required>
            <p class="muted">starter_pack or pilot</p>

            <label for="price_cents">Price in cents</label>
            <input type="number" id="price_cents" name="price_cents" value="9900" required>

            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"></textarea>

            <label for="system_requirements">System requirements</label>
            <input type="text" id="system_requirements" name="system_requirements">

            <div class="row" style="margin-top:14px">
                <button type="submit" class="button">Create</button>
            </div>
        </form>
    </div>

    @foreach ($products as $product)
        <div class="card">
            <span class="label">{{ $product->kind }} · {{ $product->priceFormatted() }} · {{ $product->is_published ? 'published' : 'draft' }}</span>
            <h2>{{ $product->name }}</h2>

            <form method="POST" action="{{ route('admin.catalog.update', $product->id) }}">
                @csrf
                @method('PUT')
                <label for="name-{{ $product->id }}">Name</label>
                <input type="text" id="name-{{ $product->id }}" name="name" value="{{ $product->name }}" required>

                <label for="kind-{{ $product->id }}">Kind</label>
                <input type="text" id="kind-{{ $product->id }}" name="kind" value="{{ $product->kind }}" required>

                <label for="price-{{ $product->id }}">Price in cents</label>
                <input type="number" id="price-{{ $product->id }}" name="price_cents" value="{{ $product->price_cents }}" required>

                <label for="desc-{{ $product->id }}">Description</label>
                <textarea id="desc-{{ $product->id }}" name="description" rows="3">{{ $product->description }}</textarea>

                <label for="req-{{ $product->id }}">System requirements</label>
                <input type="text" id="req-{{ $product->id }}" name="system_requirements" value="{{ $product->system_requirements }}">

                <label for="pub-{{ $product->id }}">Published</label>
                <input type="checkbox" id="pub-{{ $product->id }}" name="is_published" value="1" {{ $product->is_published ? 'checked' : '' }}>

                <div class="row" style="margin-top:12px">
                    <button type="submit" class="button">Save</button>
                </div>
            </form>

            <div class="row" style="margin-top:12px">
                <form class="inline" method="POST" action="{{ route('admin.catalog.publish', $product->id) }}">
                    @csrf
                    <button type="submit" class="button secondary">{{ $product->is_published ? 'Unpublish' : 'Publish' }}</button>
                </form>
                <form class="inline" method="POST" action="{{ route('admin.catalog.destroy', $product->id) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="button danger">Delete</button>
                </form>
            </div>

            <h3>Tool slots</h3>
            <ul class="tools">
                @foreach ($product->tools as $tool)
                    <li>{{ $tool->tool_name }}</li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.catalog.tool', $product->id) }}">
                @csrf
                <label for="tool-{{ $product->id }}">Add a tool</label>
                <input type="text" id="tool-{{ $product->id }}" name="tool_name" required>
                <div class="row" style="margin-top:8px">
                    <button type="submit" class="button secondary">Add tool</button>
                </div>
            </form>

            <h3>Installer file</h3>
            <p class="muted">
                {{ $product->installer_file_path ?: 'No installer uploaded yet. Buyers will see a message that no file is published.' }}
            </p>
            <form method="POST" action="{{ route('admin.catalog.installer', $product->id) }}" enctype="multipart/form-data">
                @csrf
                <input type="file" name="installer" required>
                <div class="row" style="margin-top:8px">
                    <button type="submit" class="button accent">Upload installer</button>
                </div>
            </form>
        </div>
    @endforeach
@endsection
