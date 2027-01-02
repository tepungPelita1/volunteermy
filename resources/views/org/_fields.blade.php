{{-- Organisation details, shared by the sign-up form and the "fix and resend" form --}}
<div class="flex flex-col gap-1.5">
    <x-input-label for="name" value="Organisation name" />
    <x-text-input id="name" name="name" class="w-full" :value="old('name', $organisation->name)" required />
    <x-input-error :messages="$errors->get('name')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="registration_type" value="Registered with" />
    <select id="registration_type" name="registration_type" required
            class="h-[52px] w-full rounded-md border-field bg-white pl-[22px] pr-10 text-base focus:border-ink focus:ring-1 focus:ring-ink">
        @foreach (\App\Models\Organisation::REGISTRATION_TYPES as $value => $label)
            <option value="{{ $value }}" @selected(old('registration_type', $organisation->registration_type) === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('registration_type')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="registration_no" value="Registration number" />
    <x-text-input id="registration_no" name="registration_no" class="w-full" :value="old('registration_no', $organisation->registration_no)" required maxlength="50" placeholder="As written on the certificate" />
    <x-input-error :messages="$errors->get('registration_no')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="certificate" value="Registration certificate" />
    <input id="certificate" type="file" name="certificate" accept=".pdf,.jpg,.jpeg,.png" @required(! $organisation->exists)
           aria-describedby="certificate-hint"
           class="w-full rounded-md border border-field text-sm file:mr-4 file:h-[50px] file:border-0 file:bg-subtle file:px-5 file:font-semibold file:text-ink">
    <p id="certificate-hint" class="text-[13px] text-muted">
        PDF, JPG or PNG, up to 2 MB. Only the admin can see it.{{ $organisation->exists ? ' Leave empty to keep the current file.' : '' }}
    </p>
    @if ($errors->any() && ! $errors->has('certificate') && ! $organisation->exists)
        <p class="text-sm text-danger">Please choose the file again.</p>
    @endif
    <x-input-error :messages="$errors->get('certificate')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="phone" value="Phone" />
    <x-text-input id="phone" type="tel" name="phone" class="w-full" :value="old('phone', $organisation->phone)" required maxlength="20" />
    <x-input-error :messages="$errors->get('phone')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="website" value="Website or social page (optional)" />
    <x-text-input id="website" type="url" name="website" class="w-full" :value="old('website', $organisation->website)" placeholder="https://" />
    <x-input-error :messages="$errors->get('website')" />
</div>

<div class="flex flex-col gap-1.5">
    <x-input-label for="description" value="What you do (optional)" />
    <textarea id="description" name="description" rows="3" maxlength="1000"
              class="w-full rounded-md border-field px-[22px] py-3 text-base focus:border-ink focus:ring-1 focus:ring-ink">{{ old('description', $organisation->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" />
</div>
