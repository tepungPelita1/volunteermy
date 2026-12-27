<svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></svg>
{{-- Always in the page (hidden at 0), so the real-time bell can fill it in --}}
<span data-bell-count @class(['hidden' => ! $unread, 'absolute -right-1.5 -top-1.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-danger px-1 text-xs font-bold text-white']) aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
