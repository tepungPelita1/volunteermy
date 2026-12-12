<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;

class UserController extends Controller
{
    // GET /admin/users: everyone with an account (read-only for now)
    public function index()
    {
        $users = User::with('preference')
            ->orderBy('role')      // admin before volunteer
            ->latest()
            ->paginate(20);

        return view('admin.users.index', compact('users'));
    }
}
