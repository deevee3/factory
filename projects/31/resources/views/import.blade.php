@extends('layouts.app')

@section('title', 'Ad account import')

@section('content')
    <div class="card">
        <h2>Import ad creatives</h2>
        <p class="muted">AdLoop never connects to Meta. You export the creatives that are converting and paste or
            upload them here. Header row: <code>hook,body,cta,format,active_days,product_angle,winner_id</code>.
            Plan limit: {{ $limits->max_variations }} creatives, {{ $limits->max_ad_accounts }} ad account(s).</p>

        <form method="POST" action="{{ route('import.save') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="source" value="csv_upload">
            <label for="account_name">Ad account name</label>
            <input type="text" id="account_name" name="account_name" value="{{ old('account_name', 'Meta ad account') }}" required>
            <label for="csv_file">CSV file</label>
            <input type="file" id="csv_file" name="csv_file" accept=".csv,text/plain">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>

        <form method="POST" action="{{ route('import.save') }">
            @csrf
            <input type="hidden" name="source" value="csv_paste">
            <label for="account_name_paste">Ad account name (paste rows)</label>
            <input type="text" id="account_name_paste" name="account_name" value="{{ old('account_name', 'Pasted creatives') }}" required>
            <label for="csv">Rows</label>
            <textarea id="csv" name="csv" placeholder="hook,body,cta,format,active_days&#10;I tried this for 30 days,Before/after,Start today,Static image,64"></textarea>
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Save</button>
            </div>
        </form>

        <form method="POST" action="{{ route('import.clear') }}">
            @csrf
            <button type="submit" class="button secondary">Clear draft rows</button>
        </form>
    </div>

    <div class="card">
        <h2>Imported ad accounts</h2>
        @if ($accounts->isEmpty())
            <p class="muted">Nothing imported yet.</p>
        @else
            <table>
                <thead>
                    <tr><th>Account</th><th>Source</th><th>Imported</th><th>Status</th><th>Creatives</th></tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $account)
                        <tr>
                            <td>{{ $account->account_name }}</td>
                            <td>{{ $account->source }}</td>
                            <td>{{ $account->imported_at?->toDateString() ?? '-' }}</td>
                            <td>{{ $account->status }}</td>
                            <td>{{ $account->creatives->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Creatives available for briefs</h2>
        <table>
            <thead>
                <tr><th>Winner</th><th>Angle</th><th>Hook</th><th>Body</th><th>CTA</th><th>Format</th><th>Days active</th><th>Source</th></tr>
            </thead>
            <tbody>
                @foreach ($seeded as $creative)
                    <tr>
                        <td class="mono">{{ $creative->winner_id }}</td>
                        <td>{{ $creative->product_angle }}</td>
                        <td class="mono">{{ $creative->hook }}</td>
                        <td class="mono">{{ $creative->body }}</td>
                        <td class="mono">{{ $creative->cta }}</td>
                        <td>{{ $creative->format }}</td>
                        <td>{{ $creative->active_days }}</td>
                        <td class="muted">{{ $creative->source_rule }}</td>
                    </tr>
                @endforeach
                @foreach ($creatives as $creative)
                    <tr>
                        <td class="mono">{{ $creative->winner_id }}</td>
                        <td>{{ $creative->product_angle }}</td>
                        <td class="mono">{{ $creative->hook }}</td>
                        <td class="mono">{{ $creative->body }}</td>
                        <td class="mono">{{ $creative->cta }}</td>
                        <td>{{ $creative->format }}</td>
                        <td>{{ $creative->active_days }}</td>
                        <td class="muted">{{ $creative->source_rule }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
