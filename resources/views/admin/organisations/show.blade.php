<x-app-layout>
    <x-slot name="header">
        <a href="{{ route('admin.organisations.index', ['status' => $organisation->status]) }}" class="mb-3 inline-block text-sm text-muted hover:text-ink">&larr; Back to organisations</a>
        <h1 class="mb-2.5 text-[34px] font-bold leading-tight tracking-tight">{{ $organisation->name }}</h1>
        <span class="inline-flex rounded-md border border-line px-2 py-0.5 text-xs font-medium capitalize">{{ $organisation->status }}</span>
    </x-slot>

    <div class="grid max-w-5xl gap-10 lg:grid-cols-[1fr_320px]">
        <div>
            @include('org._details')
            <a href="{{ route('admin.organisations.certificate', $organisation) }}" target="_blank" rel="noopener"
               class="mt-5 inline-flex h-11 items-center rounded-md border border-field px-5 text-[15px] font-semibold hover:border-ink">Open certificate</a>
        </div>

        <aside class="h-fit rounded-xl border border-line p-6">
            <h2 class="font-semibold">Decision</h2>
            <p class="mt-1 text-sm text-muted">Does the name and number match the certificate?</p>

            @if ($organisation->status !== 'approved')
                <form method="POST" action="{{ route('admin.organisations.status', $organisation) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="approved">
                    <button class="h-11 w-full rounded-md bg-ink text-[15px] font-semibold text-white hover:bg-black">Approve</button>
                </form>
            @endif

            @if ($organisation->status !== 'rejected')
                <form method="POST" action="{{ route('admin.organisations.status', $organisation) }}" class="mt-5 border-t border-line pt-5">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="rejected">
                    <x-input-label for="rejection_reason" value="Reason for rejecting" />
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="500" required
                              class="mt-1.5 w-full rounded-md border-field text-[15px] focus:border-ink focus:ring-1 focus:ring-ink">{{ old('rejection_reason') }}</textarea>
                    <x-input-error :messages="$errors->get('rejection_reason')" />
                    <button class="mt-3 h-11 w-full rounded-md border border-field text-[15px] font-semibold text-danger hover:border-danger">Reject</button>
                </form>
            @else
                <p class="mt-5 border-t border-line pt-5 text-sm"><span class="text-muted">Rejected because:</span> {{ $organisation->rejection_reason }}</p>
            @endif
        </aside>
    </div>
</x-app-layout>
