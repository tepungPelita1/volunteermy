{{-- Organisation home: shows where the review is. Data from Org\OrganisationController@show --}}
@php
    [$title, $text, $colour] = [
        'pending' => ['Waiting for review', 'An admin is checking your certificate. Come back later to see the result.', 'bg-cat-yellow'],
        'approved' => ['Approved', 'Your organisation is verified. You can post listings for volunteers now.', 'bg-cat-green'],
        'rejected' => ['Not approved yet', 'Fix the problem below, then send it again.', 'bg-cat-orange'],
    ][$organisation->status];
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-greeting />
        <h1 class="text-[34px] font-bold leading-tight tracking-tight">{{ $organisation->name }}</h1>
    </x-slot>

    <div class="max-w-3xl">
        <section class="{{ $colour }} rounded-xl p-6 text-ink">
            <h2 class="text-xl font-bold tracking-tight">{{ $title }}</h2>
            <p class="mt-1 text-[15px]">{{ $text }}</p>
            @if ($organisation->status === 'approved')
                <a href="{{ route('org.opportunities.create') }}" class="mt-5 inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Post a listing</a>
            @endif
        </section>

        @if ($organisation->status === 'rejected')
            <section class="mt-5 rounded-xl border border-danger p-6">
                <h2 class="font-semibold text-danger">Reason from the admin</h2>
                <p class="mt-1 whitespace-pre-line text-[15px]">{{ $organisation->rejection_reason }}</p>
                <a href="{{ route('org.edit') }}" class="mt-5 inline-flex h-11 items-center rounded-md bg-ink px-5 text-[15px] font-semibold text-white hover:bg-black">Fix and send again</a>
            </section>
        @endif

        <h2 class="mb-1 mt-9 text-lg font-bold tracking-tight">Details you sent</h2>
        @include('org._details')
    </div>
</x-app-layout>
