<form method="POST" action="{{ $action }}" enctype="multipart/form-data">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <label for="title">What do you need done?</label>
    <input type="text" id="title" name="title" value="{{ old('title', $task->title ?? '') }}" required>

    <label for="category">Category</label>
    <select id="category" name="category" required>
        @foreach (['gym', 'medical', 'internet', 'other'] as $category)
            <option value="{{ $category }}" {{ old('category', $task->category ?? 'other') === $category ? 'selected' : '' }}>{{ ucfirst($category) }}</option>
        @endforeach
    </select>

    <label for="provider">Provider (who the agent calls)</label>
    <input type="text" id="provider" name="provider" value="{{ old('provider', $task->provider ?? '') }}" required>

    <label for="phone_number">Phone number</label>
    <input type="tel" id="phone_number" name="phone_number" value="{{ old('phone_number', $task->phone_number ?? '') }}" required>
    <p class="muted">Required — an agent cannot be assigned a call without a number to dial.</p>

    <label for="account_number">Account or reference number (optional)</label>
    <input type="text" id="account_number" name="account_number" value="{{ old('account_number', $task->account_number ?? '') }}">

    <label for="desired_outcome">Desired outcome</label>
    <input type="text" id="desired_outcome" name="desired_outcome" value="{{ old('desired_outcome', $task->desired_outcome ?? '') }}">

    <label for="constraints">Constraints</label>
    <input type="text" id="constraints" name="constraints" value="{{ old('constraints', $task->constraints ?? '') }}">
    <p class="muted">For example: "no plan above $60 a month". Offers below this get flagged for you.</p>

    <label for="notes">Notes</label>
    <textarea id="notes" name="notes">{{ old('notes', $task->notes ?? '') }}</textarea>

    @if ($method === 'POST')
        <label for="document">Attach a document (PDF, PNG, JPG, or TXT)</label>
        <input type="file" id="document" name="document" accept=".pdf,.png,.jpg,.jpeg,.txt">
    @endif

    <div class="row" style="margin-top: 16px;">
        <button type="submit" class="button">{{ $submitLabel }}</button>
        <a class="button secondary" href="{{ $cancelUrl }}">Cancel</a>
    </div>

    @if ($method === 'POST')
        <p class="muted" style="margin-top: 12px;">Scenarios available today:
            @foreach ($scenarios as $scenario)
                <span class="mono">{{ $scenario->name }} ({{ $scenario->hold_seconds }}s)</span>{{ $loop->last ? '' : ', ' }}
            @endforeach
        </p>
    @endif
</form>
