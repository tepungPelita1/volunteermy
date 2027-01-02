{{-- One form for both create and edit: $source->exists tells them apart --}}
<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.sources.index') }}" class="mb-3 inline-block text-sm text-muted hover:text-ink">&larr; Back to sources</a>
        <h1 class="mb-2.5 text-[34px] font-bold tracking-tight">{{ $source->exists ? 'Edit source' : 'Add source' }}</h1>
        <p class="text-[15px] text-muted">Make sure the site allows scraping. A new site also needs its own scraper class before the scraper can read it.</p>
    </x-slot>

    <form method="POST"
          action="{{ $source->exists ? route('admin.sources.update', $source) : route('admin.sources.store') }}"
          class="max-w-4xl">
        @csrf
        @if ($source->exists)
            @method('PUT')
        @endif

        <div class="grid gap-4 border-t border-divider py-7 md:grid-cols-[260px_1fr] md:gap-10">
            <div>
                <h2 class="font-semibold">Website</h2>
                <p class="mt-1 text-sm text-muted">The page that lists volunteering opportunities.</p>
            </div>
            <div class="space-y-4">
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Name</span>
                    <x-text-input name="name" :value="old('name', $source->name)" class="w-full" required placeholder="e.g. SPCA Penang" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="mb-1.5 block text-sm text-muted">Link</span>
                    <x-text-input type="url" name="base_url" :value="old('base_url', $source->base_url)" class="w-full" required placeholder="https://..." />
                    <x-input-error :messages="$errors->get('base_url')" class="mt-2" />
                </label>
                <label class="flex items-center gap-3">
                    {{-- Unticked boxes send nothing, so a hidden 0 comes first --}}
                    <input type="hidden" name="active" value="0">
                    <input type="checkbox" name="active" value="1" @checked(old('active', $source->active))
                           class="h-5 w-5 rounded border-field text-ink focus:ring-ink">
                    <span>On (include in scraper runs)</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end gap-3 border-t border-divider pt-7">
            <a href="{{ route('admin.sources.index') }}"
               class="inline-flex h-[52px] items-center rounded-md border border-field px-6 font-semibold hover:border-ink">Cancel</a>
            <x-primary-button>{{ $source->exists ? 'Save changes' : 'Add source' }}</x-primary-button>
        </div>
    </form>
</x-app-layout>
