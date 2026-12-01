@extends('layouts.app')

@section('title', 'Case study pack')

@section('content')
    <div class="card">
        <h2>Package a pilot case study</h2>
        <p class="muted">The render path is labelled honestly: M4 Phase 1 is not verified live, so the pilot runs
            hand-run / Motion Bot / vidbot. Pick the pack, the brand, and the render path used.</p>

        <form method="POST" action="{{ route('case-studies.store') }}">
            @csrf
            <label for="pack_id">Brief pack</label>
            <select id="pack_id" name="pack_id" required>
                @foreach ($packs as $pack)
                    <option value="{{ $pack->id }}">Pack #{{ $pack->id }} — {{ $pack->week_start->toDateString() }} ({{ $pack->briefs->count() }} briefs)</option>
                @endforeach
            </select>

            <label for="brand_name">Brand</label>
            <input type="text" id="brand_name" name="brand_name" value="{{ old('brand_name', 'Reynard\'s') }}" required>

            <label for="render_path">Render path</label>
            <select id="render_path" name="render_path" required>
                @foreach ($renderPaths as $path)
                    <option value="{{ $path->path_name }}">{{ $path->path_name }} — {{ $path->status }}</option>
                @endforeach
            </select>

            <label for="pilot_status">Pilot status</label>
            <select id="pilot_status" name="pilot_status">
                <option value="pilot">pilot ($0 proof-only)</option>
                <option value="signed">signed</option>
                <option value="paid">paid</option>
            </select>

            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Create case study</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Case studies</h2>
        @if ($caseStudies->isEmpty())
            <p class="muted">No case studies saved yet.</p>
        @else
            <table>
                <thead><tr><th>Brand</th><th>Render path</th><th>Pilot status</th><th>Pack</th><th></th></tr></thead>
                <tbody>
                    @foreach ($caseStudies as $study)
                        <tr>
                            <td>{{ $study->brand_name }}</td>
                            <td class="mono">{{ $study->render_path }}</td>
                            <td>{{ $study->pilot_status }}</td>
                            <td>#{{ $study->pack_id }}</td>
                            <td><a href="{{ route('case-studies.export', $study) }}">Export</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
