@extends('layouts.app')

@section('title', 'Next action')

@section('content')
    @if ($featured->isNotEmpty())
        <div class="card featured">
            <h2>Featured this week</h2>
            @foreach ($featured as $listing)
                <p><strong>{{ $listing->action_text }}</strong></p>
                <p class="muted">{{ $listing->business_name }} · {{ $listing->neighborhood }} · near {{ $listing->nearby_place }} · through {{ $listing->end_date->format('M j') }}</p>
            @endforeach
        </div>
    @endif

    <div class="card">
        <h2>Your next action</h2>
        <div id="action">
            @if ($next)
                <p><strong>{{ $next['action_text'] }}</strong></p>
                <p class="muted">
                    {{ $next['neighborhood'] }}
                    @if ($next['nearby_place']) · near {{ $next['nearby_place'] }} @endif
                    · proof: {{ $next['proof_type'] }}
                    @if ($next['business_name']) · featured by {{ $next['business_name'] }} @endif
                </p>
            @else
                <p class="muted">No actions are seeded yet. Run <code>php artisan migrate</code>.</p>
            @endif
        </div>

        <form class="row" style="margin-top: 14px;" id="filters">
            <label for="neighborhood">Neighborhood</label>
            <select id="neighborhood" name="neighborhood">
                <option value="">Any neighborhood</option>
                @foreach ($neighborhoods as $name)
                    <option value="{{ $name }}" {{ $neighborhood === $name ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>

            <label for="goal">Goal</label>
            <select id="goal" name="goal">
                <option value="">Any goal</option>
                @foreach ($goals as $keyword)
                    <option value="{{ $keyword }}" {{ $goal === $keyword ? 'selected' : '' }}>{{ $keyword }}</option>
                @endforeach
            </select>
        </form>
        <p class="muted">Changing a selector picks the next action without reloading the page.</p>
    </div>

    <div class="card">
        <h2>Mark it done and leave a proof</h2>
        <p class="muted">A note, a photo, or just the time. Everything is saved on the server, never in localStorage.</p>
        <form method="POST" action="{{ route('dashboard.complete') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" id="source" name="source" value="{{ $next['source'] ?? 'action' }}">
            <input type="hidden" id="target-id" name="id" value="{{ $next['id'] ?? '' }}">
            <label for="proof_note">Proof note</label>
            <input type="text" id="proof_note" name="proof_note" placeholder="What you saw, touched, or made">
            <label for="proof_photo">Proof photo (optional)</label>
            <input type="file" id="proof_photo" name="proof_photo" accept="image/*">
            <div class="row" style="margin-top: 12px;">
                <button type="submit" class="button">Mark done</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Journal preview</h2>
        @if ($journal->isEmpty())
            <p class="muted">Nothing completed yet.</p>
        @else
            @foreach ($journal as $entry)
                <p>{{ $entry->text() }} — {{ $entry->proof_type }} proof, {{ $entry->completed_at->format('M j, Y H:i') }}</p>
            @endforeach
        @endif
        <p class="muted">
            {{ $user->promo_unlocked ? 'The 30-action Cincinnati pack is unlocked.' : 'Pack locked — redeem a promo code in Settings, or buy the $5 pack on Billing.' }}
        </p>
        <div class="row" style="margin-top: 12px;">
            <a class="button secondary" href="{{ route('journal') }}">Open the journal</a>
        </div>
    </div>

    <script>
        const actionBox = document.getElementById('action');
        const sourceField = document.getElementById('source');
        const idField = document.getElementById('target-id');
        const neighborhoodSelect = document.getElementById('neighborhood');
        const goalSelect = document.getElementById('goal');

        function render(next) {
            if (! next) {
                actionBox.innerHTML = '<p class="muted">No actions available.</p>';
                sourceField.value = '';
                idField.value = '';
                return;
            }
            const meta = [
                next.neighborhood,
                next.nearby_place ? 'near ' + next.nearby_place : null,
                'proof: ' + next.proof_type,
                next.business_name ? 'featured by ' + next.business_name : null,
            ].filter(Boolean).join(' · ');
            actionBox.innerHTML = '<p><strong>' + next.action_text + '</strong></p><p class="muted">' + meta + '</p>';
            sourceField.value = next.source;
            idField.value = next.id;
        }

        neighborhoodSelect.addEventListener('change', refresh);
        goalSelect.addEventListener('change', refresh);

        async function refresh() {
            const params = new URLSearchParams({
                neighborhood: neighborhoodSelect.value,
                goal: goalSelect.value,
            });
            const response = await fetch('{{ route('dashboard.next') }}?' + params);
            render(await response.json());
        }
    </script>
@endsection
