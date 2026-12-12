{{-- Global toast for session('status'), shown by both layouts.
     Disappears after 4 seconds (Alpine), or when closed. --}}
@php
    $status = session('status');
    // Breeze profile pages flash short codes and show their own inline text; they are not toasts.
    $skip = ['profile-updated', 'password-updated', 'verification-link-sent'];
@endphp

@if ($status && ! in_array($status, $skip))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 4000)" x-show="show" x-transition.opacity.duration.300ms
         class="pointer-events-none fixed inset-x-0 bottom-6 z-50 flex justify-center px-4">
        <div role="status" aria-live="polite"
             class="pointer-events-auto flex items-center gap-4 rounded-md bg-ink px-5 py-3 text-[15px] font-medium text-white">
            <span>{{ $status }}</span>
            <button type="button" @click="show = false" class="rounded p-0.5 text-white/70 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="Close">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
    </div>
@endif
