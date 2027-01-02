<x-guest-layout>
    <x-slot name="topLink">
        New here? <a href="{{ route('register') }}" class="font-semibold text-ink hover:underline">Sign up</a>
    </x-slot>

    <h1 class="mb-2 text-[40px] font-bold tracking-tight">Welcome back</h1>
    <p class="mb-8 text-muted">Log in to see volunteering near you.</p>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-3.5">
        @csrf

        <!-- Email Address -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="you@example.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <!-- Remember Me + forgot password -->
        <div class="mt-1 flex items-center justify-between gap-3 text-sm">
            <label for="remember_me" class="inline-flex items-center gap-2.5 text-muted">
                <input id="remember_me" type="checkbox" name="remember" class="h-[18px] w-[18px] rounded border-field text-ink focus:ring-ink">
                {{ __('Remember me') }}
            </label>
            @if (Route::has('password.request'))
                <a class="font-semibold text-ink hover:underline" href="{{ route('password.request') }}">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        <x-primary-button class="mt-2.5 w-full">
            {{ __('Log in') }}
        </x-primary-button>
    </form>
</x-guest-layout>
