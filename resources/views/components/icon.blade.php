@props(['name', 'size' => 'row', 'color' => null, 'label' => null])

@php
    $sizes = ['tiny' => 'w-2.5 h-2.5', 'xs' => 'w-3 h-3', 'sm' => 'w-3.5 h-3.5', 'row' => 'w-4 h-4', 'button' => 'w-[18px] h-[18px]', 'heading' => 'w-5 h-5', 'stat' => 'w-6 h-6', 'empty' => 'w-10 h-10'];
    $path = config("icons.{$name}");
@endphp

@if ($path)
    <svg {{ $attributes->class(trim(($sizes[$size] ?? $sizes['row']) . ' ' . ($color ?? ''))) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{!! $path !!}</svg>
@endif
