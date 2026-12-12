@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'h-[52px] rounded-full border-field bg-white px-[22px] text-base text-ink focus:border-ink focus:ring-1 focus:ring-ink disabled:bg-subtle']) }}>
