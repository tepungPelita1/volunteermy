<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

// The organisation's side: sign up, see the review status, fix and resend after a rejection.
class OrganisationController extends Controller
{
    // GET /register/organisation
    public function create()
    {
        return view('auth.register-organisation', ['organisation' => new Organisation]);
    }

    // POST /register/organisation: one form makes two rows (users + organisations)
    public function store(Request $request)
    {
        $account = $request->validate([
            'contact_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $details = $this->validated($request);

        // Transaction: if the second insert fails, the first is undone (no account without an organisation)
        $user = DB::transaction(function () use ($request, $account, $details) {
            $user = User::create([
                'name' => $account['contact_name'],
                'email' => $account['email'],
                'password' => $account['password'],     // hashed by the cast in User
                'role' => 'organisation',
            ]);
            $user->organisation()->create($details + [
                'certificate_path' => $request->file('certificate')->store('certificates', 'local'),
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect()->route('org.dashboard');
    }

    // GET /org: review status
    public function show(Request $request)
    {
        return view('org.dashboard', ['organisation' => $request->user()->organisation]);
    }

    // GET /org/edit: only after a rejection
    public function edit(Request $request)
    {
        $organisation = $request->user()->organisation;
        abort_unless($organisation->status === 'rejected', 403);

        return view('org.edit', ['organisation' => $organisation]);
    }

    // PUT /org: corrected details go back to pending
    public function update(Request $request)
    {
        $organisation = $request->user()->organisation;
        abort_unless($organisation->status === 'rejected', 403);

        $details = $this->validated($request, $organisation);

        // A new certificate replaces the old file; no new file = keep the old one
        if ($request->hasFile('certificate')) {
            Storage::disk('local')->delete($organisation->certificate_path);
            $details['certificate_path'] = $request->file('certificate')->store('certificates', 'local');
        }

        $organisation->update($details + ['status' => 'pending', 'rejection_reason' => null, 'reviewed_at' => null]);

        return redirect()->route('org.dashboard')->with('status', 'Sent for review again.');
    }

    // Validation shared by store and update
    private function validated(Request $request, ?Organisation $organisation = null): array
    {
        // "ppm-001 " and "PPM-001" are the same number
        $request->merge(['registration_no' => strtoupper(trim((string) $request->input('registration_no')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'registration_type' => ['required', Rule::in(array_keys(Organisation::REGISTRATION_TYPES))],
            'registration_no' => ['required', 'string', 'max:50', Rule::unique('organisations')->ignore($organisation)],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'certificate' => [$organisation ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);
        unset($data['certificate']);     // the file itself is not a column

        return $data;
    }
}
