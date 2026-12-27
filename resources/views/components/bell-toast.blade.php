{{-- Shown when a notification arrives over WebSocket (resources/js/bell.js). Sits above the "Saved" toast. --}}
<div x-data="{ show: false, title: '', timer: null }" x-show="show" x-cloak x-transition.opacity.duration.300ms
     @bell-updated.window="title = $event.detail.title; show = true; clearTimeout(timer); timer = setTimeout(() => show = false, 6000)"
     class="pointer-events-none fixed inset-x-0 bottom-20 z-50 flex justify-center px-4">
    <a href="{{ route('notifications.index') }}" role="status" aria-live="polite" x-text="title"
       class="pointer-events-auto rounded-md bg-ink px-5 py-3 text-[15px] font-medium text-white"></a>
</div>
