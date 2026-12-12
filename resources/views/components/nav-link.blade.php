{{-- Sidebar link. Pass :disabled="true" for pages that come in a later phase. --}}
@props(['active' => false, 'disabled' => false])

@php
$base = 'flex items-center gap-3.5 px-2.5 py-2 rounded-[10px] text-[15px]';
@endphp

@if ($disabled)
    <span aria-disabled="true" title="Coming in a later phase" {{ $attributes->merge(['class' => $base.' font-medium text-muted/60 cursor-not-allowed']) }}>
        {{ $slot }}
    </span>
@else
    <a {{ $attributes->merge(['class' => $base.' text-ink hover:bg-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-ink '.($active ? 'bg-hover font-bold' : 'font-medium')]) }} @if ($active) aria-current="page" @endif>
        {{ $slot }}
    </a>
@endif
