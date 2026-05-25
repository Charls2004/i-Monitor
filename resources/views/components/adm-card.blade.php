<div {{ $attributes->merge(['class' => 'adm-card maint-form-card rounded-lg']) }}>
    @if(isset($header))
        <div class="maint-form-card__header">{!! $header !!}</div>
    @endif
    <div class="maint-card-body">{{ $slot }}</div>
</div>
