<x-guest-layout>
    <x-slot name="topLink">
        Already a member? <a href="{{ route('login') }}" class="font-semibold text-ink hover:underline">Log in</a>
    </x-slot>

    <h1 class="mb-2 text-[40px] font-bold tracking-tight">Sign up to volunteer</h1>
    <p class="mb-8 text-muted">One minute now. You set your preferences next.</p>

    <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3.5">
        @csrf

        <!-- Name -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="name" :value="__('Full name')" />
            <x-text-input id="name" class="w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nur Aisyah" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <!-- Email Address -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Confirm Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password_confirmation" :value="__('Confirm password')" />
            <x-text-input id="password_confirmation" class="w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <x-primary-button class="mt-2.5 w-full">
            {{ __('Create account') }}
        </x-primary-button>
    </form>

    <p class="mt-6 border-t border-line pt-5 text-[15px] text-muted">
        Looking for volunteers? <a href="{{ route('register.organisation') }}" class="font-semibold text-ink underline">Register your organisation</a>
    </p>
</x-guest-layout>
