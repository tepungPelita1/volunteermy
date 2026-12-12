<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center h-11 px-5 rounded-full border border-field bg-white text-ink font-semibold text-sm hover:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-40 transition']) }}>
    {{ $slot }}
</button>
