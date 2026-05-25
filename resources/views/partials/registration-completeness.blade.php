{{-- Expects $completeness array from VehicleRegistrationCompleteness::assess() --}}
@php
    $compact = $compact ?? false;
    $percent = $completeness['percent'];
    $isComplete = $completeness['is_complete'];
    $barClass = $isComplete ? 'reg-complete__bar--success' : ($percent >= 50 ? 'reg-complete__bar--warn' : 'reg-complete__bar--danger');
@endphp
<div class="reg-complete {{ $compact ? 'reg-complete--compact' : '' }}" role="status" aria-label="Registration data {{ $percent }} percent complete">
    <div class="reg-complete__head">
        <span class="reg-complete__label">Data completeness</span>
        <span class="reg-complete__percent {{ $isComplete ? 'text-emerald-700' : 'text-amber-700' }}">{{ $percent }}%</span>
    </div>
    <div class="reg-complete__track" aria-hidden="true">
        <div class="reg-complete__bar {{ $barClass }}" style="width: {{ $percent }}%;"></div>
    </div>
    @if($isComplete)
        <p class="reg-complete__message reg-complete__message--ok">{{ $compact ? 'Complete' : 'All required registration information is on file.' }}</p>
    @else
        @unless($compact)
            <p class="reg-complete__message">Missing required information:</p>
        @endunless
        <ul class="reg-complete__missing">
            @foreach($completeness['missing'] as $item)
                <li><span class="reg-complete__missing-group">{{ $item['group'] }}:</span> {{ $item['label'] }}</li>
            @endforeach
        </ul>
    @endif
</div>
