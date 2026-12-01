@extends('layouts.app')

@section('title', 'Rule library')

@section('content')
    <div class="card">
        <h2>Winner selection rules</h2>
        <table>
            <thead><tr><th>Type</th><th>Key</th><th>Value</th></tr></thead>
            <tbody>
                @foreach ($rules as $rule)
                    <tr>
                        <td class="mono">{{ $rule->rule_type }}</td>
                        <td class="mono">{{ $rule->key }}</td>
                        <td>
                            <form method="POST" action="{{ route('rules.update', $rule) }}">
                                @csrf
                                <input type="hidden" name="rule_type" value="{{ $rule->rule_type }}">
                                <input type="hidden" name="key" value="{{ $rule->key }}">
                                <input type="text" name="value" value="{{ $rule->value }}">
                                <button type="submit" class="button secondary">Save</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Variation rules</h2>
        <p class="muted">These drive the generator. Past variation 5 the five rules cycle, so a 20- or 100-brief
            pack repeats the pattern with a new format and a labelled preview.</p>
        <table>
            <thead><tr><th>#</th><th>Hook rule</th><th>Body rule</th><th>CTA</th><th>Preview label</th></tr></thead>
            <tbody>
                @foreach ($variationRules as $rule)
                    <tr>
                        <td>{{ $rule->variation_number }}</td>
                        <td class="mono">{{ $rule->hook_rule }}</td>
                        <td class="mono">{{ $rule->body_rule }}</td>
                        <td class="mono">{{ $rule->cta_rule }}</td>
                        <td>{{ $rule->preview_label }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card">
        <h2>Keyword map (hooks)</h2>
        @foreach ($keywordMaps as $map)
            <form method="POST" action="{{ route('maps.update', 'keyword', $map->id) }}">
                @csrf
                <input type="text" name="type" value="{{ $map->hook_type }}" style="max-width:160px;">
                <input type="text" name="phrase" value="{{ $map->phrase }}">
                <button type="submit" class="button secondary">Save</button>
            </form>
        @endforeach
    </div>

    <div class="card">
        <h2>Body map</h2>
        @foreach ($bodyMaps as $map)
            <form method="POST" action="{{ route('maps.update', 'body', $map->id) }}">
                @csrf
                <input type="text" name="type" value="{{ $map->body_type }}" style="max-width:160px;">
                <input type="text" name="phrase" value="{{ $map->phrase }}">
                <button type="submit" class="button secondary">Save</button>
            </form>
        @endforeach
    </div>

    <div class="card">
        <h2>CTA map</h2>
        @foreach ($ctaMaps as $map)
            <form method="POST" action="{{ route('maps.update', 'cta', $map->id) }}">
                @csrf
                <input type="text" name="type" value="{{ $map->cta_type }}" style="max-width:160px;">
                <input type="text" name="phrase" value="{{ $map->phrase }}">
                <button type="submit" class="button secondary">Save</button>
            </form>
        @endforeach
    </div>
@endsection
