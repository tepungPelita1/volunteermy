<x-guest-layout>
    <x-slot name="topLink">
        Want to volunteer? <a href="{{ route('register') }}" class="font-semibold text-ink hover:underline">Sign up here</a>
    </x-slot>

    <h1 class="mb-2 text-[40px] font-bold leading-tight tracking-tight">Register your organisation</h1>
    <p class="mb-8 text-muted">An admin checks your certificate before your account is approved.</p>

    {{-- multipart/form-data is needed for the file upload --}}
    <form method="POST" action="{{ route('register.organisation') }}" enctype="multipart/form-data" class="flex flex-col gap-3.5">
        @csrf

        <h2 class="text-lg font-bold tracking-tight">Organisation</h2>
        @include('org._fields')

        <h2 class="mt-5 border-t border-line pt-6 text-lg font-bold tracking-tight">Your login</h2>
        <div class="flex flex-col gap-1.5">
            <x-input-label for="contact_name" value="Contact person" />
            <x-text-input id="contact_name" name="contact_name" class="w-full" :value="old('contact_name')" required autocomplete="name" />
            <x-input-error :messages="$errors->get('contact_name')" />
        </div>
        <div class="flex flex-col gap-1.5">
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" type="email" name="email" class="w-full" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" />
        </div>
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password" value="Password" />
            <x-text-input id="password" type="password" name="password" class="w-full" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password_confirmation" value="Confirm password" />
            <x-text-input id="password_confirmation" type="password" name="password_confirmation" class="w-full" required autocomplete="new-password" />
        </div>

        <x-primary-button class="mt-2.5 w-full">Send for review</x-primary-button>
    </form>
</x-guest-layout>
