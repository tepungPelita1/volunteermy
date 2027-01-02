{{-- Read-only details, shared by the organisation's page and the admin's review page --}}
<dl class="divide-y divide-divider text-[15px]">
    @foreach ([
        'Registered with' => \App\Models\Organisation::REGISTRATION_TYPES[$organisation->registration_type],
        'Registration number' => $organisation->registration_no,
        'Contact person' => $organisation->user->name,
        'Email' => $organisation->user->email,
        'Phone' => $organisation->phone,
        'Website' => $organisation->website ?: '-',
        'What they do' => $organisation->description ?: '-',
        'Sent on' => $organisation->created_at->format('j M Y'),
    ] as $label => $value)
        <div class="grid gap-1 py-3 sm:grid-cols-[200px_1fr]">
            <dt class="text-muted">{{ $label }}</dt>
            <dd class="break-words font-medium">{{ $value }}</dd>
        </div>
    @endforeach
</dl>
