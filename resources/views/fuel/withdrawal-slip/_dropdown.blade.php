{{--
    Reusable searchable dropdown for withdrawal slip forms.
    Props:
      $dropId      - unique HTML id prefix
      $options     - array of strings
      $selected    - currently selected value
      $placeholder - placeholder text
      $hiddenId    - id of the hidden input to update
      $previewFn   - optional JS function name to call on select ('unit','particulars')
      $allowSearch - bool, default true
      $allowAdd    - bool, default true
      $allowDelete - bool, default false
      $searchAsField - bool, default false; use the visible field as search and selected display
--}}
@php
    $allowAdd   = $allowAdd ?? true;
    $allowSearch = $allowSearch ?? true;
    $allowDelete = $allowDelete ?? false;
    $searchAsField = $searchAsField ?? false;
    $previewFn  = $previewFn ?? '';
@endphp

<div class="ws-dropdown-wrap"
     id="{{ $dropId }}"
     data-hidden-id="{{ $hiddenId }}"
     data-options='@json(array_values($options))'
     data-selected="{{ $selected }}"
     data-search-as-field="{{ $searchAsField ? '1' : '0' }}"
     data-allow-delete="{{ $allowDelete ? '1' : '0' }}"
     data-preview-fn="{{ $previewFn }}">

    {{-- Toggle button --}}
    <{{ $searchAsField ? 'div' : 'button' }} @if(!$searchAsField) type="button" @endif class="ws-dropdown-toggle" data-placeholder="{{ $placeholder }}">
        @if($searchAsField)
        <input type="text" class="ws-dropdown-search ws-dropdown-field" value="{{ $selected }}" placeholder="{{ $placeholder }}" autocomplete="off">
        @else
        <span class="ws-toggle-val {{ $selected ? '' : 'placeholder' }}">
            {{ $selected ?: $placeholder }}
        </span>
        @endif
        <svg class="ws-dropdown-caret" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.03l3.71-3.8a.75.75 0 1 1 1.08 1.04l-4.24 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/>
        </svg>
    </{{ $searchAsField ? 'div' : 'button' }}>

    {{-- Panel --}}
    <div class="ws-dropdown-panel">
        @if($allowSearch && !$searchAsField)
        {{-- Search --}}
        <div class="ws-dropdown-search-wrap" style="position:relative;">
            <svg class="ws-dropdown-search-icon" viewBox="0 0 20 20" fill="none">
                <path d="M8.5 14a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="m13 13 3.75 3.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <input type="text" class="ws-dropdown-search" placeholder="Search options..." autocomplete="off">
        </div>
        @endif

        {{-- List --}}
        <div class="ws-dropdown-list" role="listbox"></div>
        <p class="ws-dropdown-empty" style="display:none;">No options found.</p>

        {{-- Add new option --}}
        @if($allowAdd)
        <div class="ws-dropdown-footer">
            <input type="text" class="ws-dropdown-add-input" placeholder="Add new option..." autocomplete="off">
            <button type="button" class="ws-dropdown-add-btn">Add</button>
        </div>
        @endif
    </div>
</div>
