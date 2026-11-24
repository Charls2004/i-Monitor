<div class="reminder-dropdown" data-reminder-dropdown>
    <span id="{{ $controlId }}-label" class="reminder-dropdown__label">{{ $label }}</span>
    <input type="hidden" id="{{ $controlId }}" value="{{ $selectedValue }}">
    <button type="button" class="reminder-dropdown__button" aria-haspopup="listbox" aria-expanded="false" aria-controls="{{ $controlId }}-list" aria-labelledby="{{ $controlId }}-label {{ $controlId }}-value">
        <span id="{{ $controlId }}-value" data-selected-label>{{ collect($options)->firstWhere('value', $selectedValue)['label'] ?? $options[0]['label'] }}</span>
        <svg class="reminder-dropdown__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
    </button>
    <div id="{{ $controlId }}-list" class="reminder-dropdown__list" role="listbox" aria-labelledby="{{ $controlId }}-label" hidden>
        @foreach($options as $option)
            <button type="button" id="{{ $controlId }}-option-{{ $loop->index }}" class="reminder-dropdown__option {{ $option['value'] === $selectedValue ? 'is-selected' : '' }}" role="option" data-value="{{ $option['value'] }}" aria-selected="{{ $option['value'] === $selectedValue ? 'true' : 'false' }}" tabindex="-1">
                <span>{{ $option['label'] }}</span>
                <svg class="reminder-dropdown__check" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg>
            </button>
        @endforeach
    </div>
</div>
