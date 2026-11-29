@extends('layouts.app')

@section('title', 'Policies and rules')

@section('content')
    <div class="card">
        <h1>Policies &amp; rules</h1>
        <p class="muted">
            @if ($team->isPaid())
                Your team's rules. Changes apply to the next spend request.
            @else
                Read-only on the Free plan. <a href="{{ route('billing') }}">Upgrade</a to add, edit, disable, or
                delete rules, and to add keywords and merchant categories.
            @endif
        </p>
    </div>

    <div class="card">
        <h2>Scoring rules</h2>
        <table>
            <thead><tr><th>Condition</th><th>Value</th><th>Score</th><th>Action</th><th>Status</th>@if ($team->isPaid())<th>Edit</th>@endif</tr></thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td>{{ $rule->condition_type }}</td>
                        <td class="mono">{{ $rule->condition_value ?? '—' }}</td>
                        <td class="number">+{{ $rule->score }}</td>
                        <td>{{ $rule->action }}</td>
                        <td>{{ $rule->enabled ? 'enabled' : 'disabled' }}</td>
                        @if ($team->isPaid())
                            <td>
                                <form class="inline" method="POST" action="{{ route('rules.toggle', $rule->id) }}">
                                    @csrf
                                    <button type="submit" class="button secondary">{{ $rule->enabled ? 'Disable' : 'Enable' }}</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('rules.update', $rule->id) }}">
                                    @method('PUT')
                                    @csrf
                                    <input type="hidden" name="condition_type" value="{{ $rule->condition_type }}">
                                    <input type="hidden" name="condition_value" value="{{ $rule->condition_value }}">
                                    <input type="number" name="score" value="{{ $rule->score }}" style="max-width:90px">
                                    <button type="submit" class="button secondary">Edit</button>
                                </form>
                                <form class="inline" method="POST" action="{{ route('rules.destroy', $rule->id) }}">
                                    @method('DELETE')
                                    @csrf
                                    <button type="submit" class="button danger">Delete</button>
                                </form>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($team->isPaid())
            <form method="POST" action="{{ route('rules.store') }}" class="row" style="margin-top: 14px;">
                @csrf
                <label for="condition_type">Add rule — condition
                    <select id="condition_type" name="condition_type">
                        <option value="amount_over_budget">amount over budget</option>
                        <option value="amount_over_daily_limit">amount over daily limit</option>
                        <option value="denied_category">denied category</option>
                        <option value="fraud_keyword">fraud keyword</option>
                        <option value="amount_over_half_budget">amount over % of budget</option>
                        <option value="allowed_category">allowed category</option>
                    </select>
                </label>
                <label for="condition_value">Value
                    <input type="text" id="condition_value" name="condition_value" value="">
                </label>
                <label for="score">Score
                    <input type="number" id="score" name="score" value="20" min="0" max="200">
                </label>
                <label for="action">Action
                    <select id="action" name="action">
                        <option value="score">score</option>
                        <option value="deny">deny</option>
                        <option value="limit">limit</option>
                    </select>
                </label>
                <button type="submit" class="button">Add rule</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Keywords</h2>
        <p class="ledger">
            @foreach ($keywords as $keyword)
                {{ $keyword->keyword }} ({{ $keyword->type }}{{ $keyword->enabled ? '' : ', disabled' }}){{ $loop->last ? '' : ', ' }}
            @endforeach
        </p>
        @if ($team->isPaid())
            <form method="POST" action="{{ route('rules.keywords') }}" class="row">
                @csrf
                <label for="keyword">Add keyword
                    <input type="text" id="keyword" name="keyword" value="">
                </label>
                <label for="type">Type
                    <select id="type" name="type">
                        <option value="fraud">fraud</option>
                        <option value="allowed">allowed</option>
                        <option value="denied">denied</option>
                    </select>
                </label>
                <button type="submit" class="button">Add keyword</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Merchant categories</h2>
        <table>
            <thead><tr><th>Category</th><th>Status</th></tr></thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td><span class="badge {{ $category->status === 'allowed' ? 'approve' : 'deny' }}">{{ $category->status }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($team->isPaid())
            <form method="POST" action="{{ route('rules.categories') }}" class="row">
                @csrf
                <label for="name">Add category
                    <input type="text" id="name" name="name" value="">
                </label>
                <label for="status">Status
                    <select id="status" name="status">
                        <option value="allowed">allowed</option>
                        <option value="denied">denied</option>
                    </select>
                </label>
                <button type="submit" class="button">Add category</button>
            </form>
        @endif
    </div>
@endsection
