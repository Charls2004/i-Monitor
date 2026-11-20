@php
    $fieldName = $name;
    $fieldId = $id ?? $name;
    $selectedValue = old($fieldName, $value ?? '');
    $optionItems = collect($options ?? [])
        ->map(fn ($option) => is_object($option) ? ($option->value ?? null) : $option)
        ->filter(fn ($option) => filled($option))
        ->map(fn ($option) => preg_replace('/\s+/', ' ', trim((string) $option)))
        ->filter()
        ->unique(fn ($option) => mb_strtolower($option))
        ->sortBy(fn ($option) => mb_strtolower($option))
        ->values();
@endphp

@once
<style>
    .vehicle-option-manager {
        position: relative;
        width: 100%;
    }

    .vehicle-option-manager.is-open {
        z-index: 60;
    }

    .vehicle-option-manager__toggle {
        width: 100%;
        min-height: 2.75rem;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: 0.75rem;
        padding: 0.625rem 0.875rem;
        border: 1px solid #d1d5db;
        border-radius: 0.75rem;
        background: #fff;
        color: #111827;
        text-align: left;
        transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease, background-color 0.18s ease;
    }

    .vehicle-option-manager__toggle:hover {
        border-color: #9ca3af;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
    }

    .vehicle-option-manager.is-open .vehicle-option-manager__toggle {
        border-color: #3b82f6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
    }

    .vehicle-option-manager__toggle-value {
        display: block;
        min-width: 0;
        width: 100%;
        border: 0;
        outline: 0;
        background: transparent;
        padding: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.95rem;
        line-height: 1.2;
    }

    .vehicle-option-manager__toggle-value::placeholder {
        color: #9ca3af;
        opacity: 1;
    }

    .vehicle-option-manager__caret {
        flex: 0 0 auto;
        width: 1rem;
        height: 1rem;
        color: #6b7280;
        transition: transform 0.18s ease;
    }

    .vehicle-option-manager.is-open .vehicle-option-manager__caret {
        transform: rotate(180deg);
    }

    .vehicle-option-manager__panel {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 0.5rem);
        z-index: 40;
        margin-top: 0.5rem;
        border: 1px solid #e5e7eb;
        border-radius: 0.875rem;
        background: #fff;
        box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
        overflow: hidden;
        max-height: 0;
        opacity: 0;
        transform: translateY(-6px) scale(0.985);
        pointer-events: none;
        transition: max-height 0.22s ease, opacity 0.18s ease, transform 0.18s ease;
    }

    .vehicle-option-manager.is-open-up .vehicle-option-manager__panel {
        top: auto;
        bottom: calc(100% + 0.5rem);
        transform-origin: bottom center;
    }

    .vehicle-option-manager.is-open .vehicle-option-manager__panel {
        max-height: 18rem;
        opacity: 1;
        transform: translateY(0) scale(1);
        pointer-events: auto;
    }

    .vehicle-option-manager__list {
        max-height: 10rem;
        overflow-y: auto;
        padding: 0.35rem;
    }

    .vehicle-option-manager__option {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.65rem 0.75rem;
        border-radius: 0.75rem;
        color: #111827;
        text-align: left;
        font-size: 0.92rem;
        transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
    }

    .vehicle-option-manager__option:hover {
        background: #f3f4f6;
    }

    .vehicle-option-manager__option.is-selected {
        background: #eff6ff;
        color: #1d4ed8;
    }

    .vehicle-option-manager__option-value {
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .vehicle-option-manager__option-check {
        flex: 0 0 auto;
        font-size: 0.7rem;
        font-weight: 700;
        opacity: 0;
        transition: opacity 0.15s ease;
    }

    .vehicle-option-manager__option.is-selected .vehicle-option-manager__option-check {
        opacity: 1;
    }

    .vehicle-option-manager__empty {
        padding: 0.75rem 0.875rem 0.5rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    .vehicle-option-manager__footer {
        padding: 0.75rem;
        border-top: 1px solid #eef2f7;
    }

    .vehicle-option-manager__value {
        display: none;
    }

    @media (max-width: 640px) {
        .vehicle-option-manager__panel {
            max-height: 24rem;
        }

        .vehicle-option-manager__list {
            max-height: 9.5rem;
        }
    }
</style>
@endonce

<div class="maint-field {{ $wrapperClass ?? '' }}" @if(!empty($completenessKey)) data-completeness-key="{{ $completenessKey }}" @endif>
    <label class="maint-field__label">{{ $label }} @if(!empty($required))<span class="text-red-500">*</span>@endif</label>
    <div class="vehicle-option-manager h-11" data-option-category="{{ $category }}" data-field-name="{{ $fieldName }}" data-selected-value="{{ $selectedValue }}" data-base-options='@json($optionItems->values())' data-placeholder-text="{{ $placeholder ?? 'Select an option' }}">
        <input type="hidden" name="{{ $fieldName }}" class="vehicle-option-manager__value" value="{{ $selectedValue }}">

        <div class="vehicle-option-manager__toggle" aria-haspopup="listbox" aria-expanded="false">
            <input
                type="text"
                class="vehicle-option-manager__toggle-value"
                value="{{ $selectedValue }}"
                placeholder="{{ $placeholder ?? 'Select or search options' }}"
                autocomplete="off"
                role="combobox"
                aria-autocomplete="list"
                aria-expanded="false"
            >
            <svg class="vehicle-option-manager__caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.03l3.71-3.8a.75.75 0 1 1 1.08 1.04l-4.24 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" />
            </svg>
        </div>

        <div class="vehicle-option-manager__panel" aria-hidden="true">
            <div class="vehicle-option-manager__list" role="listbox"></div>
            <p class="vehicle-option-manager__empty hidden" aria-live="polite">No options found.</p>

            <div class="vehicle-option-manager__footer">
                <div class="vehicle-option-manager__controls">
                    <div class="maint-field__box">
                        <input
                            type="text"
                            class="vehicle-option-manager__input"
                            placeholder="{{ $inputPlaceholder ?? 'Add a new option' }}"
                            autocomplete="off"
                        >
                    </div>
                    <button type="button" class="maint-btn-inline vehicle-option-manager__add">Add</button>
                </div>
            </div>

            <p class="vehicle-option-manager__feedback hidden" aria-live="polite"></p>
        </div>
    </div>

    @if(!empty($hint))
        <p class="maint-field__hint">{{ $hint }}</p>
    @endif
</div>
