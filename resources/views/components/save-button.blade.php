{{-- Heart button: save / unsave a listing (pivot table saved_opportunities).
     Guests get a link to log in; admins and organisations see nothing (saving is for volunteers). --}}
@props(['opportunity'])

@php
    $user = auth()->user();
    $saved = $user && $user->hasSaved($opportunity);
    $classes = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-md border hover:border-ink';
@endphp

@if (! $user)
    <a href="{{ route('login') }}" class="{{ $classes }} border-field" aria-label="Log in to save" title="Log in to save">
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
    </a>
@elseif ($user->isVolunteer())
    {{-- Saved: DELETE removes the pivot row. Not saved: POST adds it. --}}
    <form method="POST" action="{{ $saved ? route('saved.destroy', $opportunity) : route('saved.store', $opportunity) }}">
        @csrf
        @if ($saved)
            @method('DELETE')
        @endif
        <button type="submit" @class([$classes, 'border-ink bg-ink text-white' => $saved, 'border-field' => ! $saved])
                aria-label="{{ $saved ? 'Remove from saved' : 'Save' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}"
                title="{{ $saved ? 'Remove from saved' : 'Save' }}">
            <svg class="h-5 w-5" fill="{{ $saved ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linejoin="round" d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg>
        </button>
    </form>
@endif
