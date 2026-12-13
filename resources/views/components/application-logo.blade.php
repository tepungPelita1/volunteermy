{{-- VolunteerMY mark: four squares in Jalur Gemilang colours
     (blue canton, yellow star/crescent, red, white square with a black outline). Same design as public/favicon.svg --}}
@php
    $blue = '#010066';
    $yellow = '#FFCC00';
    $red = '#CC0001';
@endphp
<span aria-hidden="true" {{ $attributes->merge(['class' => 'grid grid-cols-[9px_9px] gap-0.5']) }}>
    <span class="h-[9px] rounded-[3px]" style="background: {{ $blue }}"></span>
    <span class="h-[9px] rounded-[3px]" style="background: {{ $yellow }}"></span>
    <span class="h-[9px] rounded-[3px]" style="background: {{ $red }}"></span>
    <span class="h-[9px] rounded-[3px] border-[1.5px] border-ink bg-white"></span>
</span>
