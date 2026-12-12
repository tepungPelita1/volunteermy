<x-app-layout>
    <x-slot name="header">
        <h1 class="text-[34px] font-bold tracking-tight">{{ __('Profile') }}</h1>
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <div class="rounded-xl border border-line p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="rounded-xl border border-line p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="rounded-xl border border-line p-6 sm:p-8">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
