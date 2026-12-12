<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center h-11 px-5 rounded-full bg-danger text-white font-semibold text-sm hover:opacity-90 focus:outline-none focus-visible:ring-2 focus-visible:ring-danger focus-visible:ring-offset-2 transition']) }}>
    {{ $slot }}
</button>
