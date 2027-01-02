<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // Tabs: users.role => label. '' = everyone.
    public const TABS = [
        '' => 'All',
        'volunteer' => 'Volunteers',
        'organisation' => 'Organisations',
        'admin' => 'Admins',
    ];

    // GET /admin/users?role=volunteer&search=aina@ (read-only)
    public function index(Request $request)
    {
        // Unknown ?role= values fall back to All
        $role = $request->query('role', '');
        $role = is_string($role) && isset(self::TABS[$role]) ? $role : '';

        $query = User::query()
            ->when($request->query('search'), fn ($q, $search) => $q->where('email', 'like', "%{$search}%"));

        // Accounts per role: ['volunteer' => 4, 'admin' => 1, ...]; the counts follow the search
        $counts = (clone $query)->selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $counts[''] = $counts->sum();

        $users = $query
            ->with(['preference', 'organisation'])
            ->when($role, fn ($q) => $q->where('role', $role))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'counts' => $counts, 'role' => $role, 'tabs' => self::TABS]);
    }
}
