<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// The admin's side: check the certificate, then approve or reject.
class OrganisationController extends Controller
{
    // GET /admin/organisations?status=pending&search=org@
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $status = in_array($status, Organisation::STATUSES, true) ? $status : 'pending';

        // Search by login email. The email is in the users table, so whereHas() looks through the relationship.
        $query = Organisation::query()
            ->when($request->query('search'), fn ($q, $search) => $q
                ->whereHas('user', fn ($user) => $user->where('email', 'like', "%{$search}%")));

        return view('admin.organisations.index', [
            'status' => $status,
            // The counts follow the search too, so the admin sees which tab has the match
            'counts' => (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'organisations' => $query->with('user')->where('status', $status)->oldest()->paginate(15)->withQueryString(),
        ]);
    }

    // GET /admin/organisations/{organisation}
    public function show(Organisation $organisation)
    {
        return view('admin.organisations.show', ['organisation' => $organisation]);
    }

    // GET /admin/organisations/{organisation}/certificate: opens the private file in the browser
    public function certificate(Organisation $organisation)
    {
        abort_unless(Storage::disk('local')->exists($organisation->certificate_path), 404);

        return Storage::disk('local')->response($organisation->certificate_path, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    // PATCH /admin/organisations/{organisation}/status
    public function updateStatus(Request $request, Organisation $organisation)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'rejection_reason' => ['nullable', 'required_if:status,rejected', 'string', 'max:500'],
        ], ['rejection_reason.required_if' => 'Tell the organisation why, so they can fix it.']);

        $organisation->update([
            'status' => $data['status'],
            'rejection_reason' => $data['status'] === 'rejected' ? $data['rejection_reason'] : null,
            'reviewed_at' => now(),
        ]);

        // Approval withdrawn: take its public listings down until they are reviewed again
        if ($data['status'] === 'rejected') {
            $organisation->opportunities()->where('status', 'approved')->update(['status' => 'pending']);
        }

        return redirect()->route('admin.organisations.index')->with('status', "\"{$organisation->name}\" {$data['status']}.");
    }
}
