<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center h-[52px] px-7 rounded-full bg-ink text-white font-semibold text-base hover:bg-black focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2 disabled:opacity-40 transition']) }}>
    {{ $slot }}
</button>
