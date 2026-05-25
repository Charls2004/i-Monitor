@props(['type' => 'button', 'variant' => 'primary'])
@php
  $base = 'adm-btn';
  $variantClass = $variant === 'secondary' ? 'adm-btn--secondary' : '';
@endphp
<button type="{{ $type }}" {{ $attributes->merge(['class' => "$base $variantClass"]) }}>
    {{ $slot }}
</button>
