{{-- Only opens after a rejection --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('org.dashboard') }}" class="mb-3 inline-block text-sm text-muted hover:text-ink">&larr; Back</a>
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">Fix and send again</h1>
        <p class="max-w-xl text-[15px] text-muted">Reason from the admin: <span class="font-medium text-ink">{{ $organisation->rejection_reason }}</span></p>
    </x-slot>

    <form method="POST" action="{{ route('org.update') }}" enctype="multipart/form-data" class="flex max-w-xl flex-col gap-3.5">
        @csrf
        @method('PUT')
        @include('org._fields')
        <x-primary-button class="mt-2.5">Send for review</x-primary-button>
    </form>
</x-app-layout>
