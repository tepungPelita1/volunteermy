<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// The bell. Rows come from the notifications table (Laravel's own structure).
class NotificationController extends Controller
{
    // GET /notifications
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->paginate(15),
        ]);
    }

    // GET /notifications/latest: only the dropdown list as HTML, fetched by resources/js/bell.js
    public function latest()
    {
        return view('notifications._latest');
    }

    // PATCH /notifications/{id}: mark one as read, then open what it is about
    public function read(Request $request, string $id)
    {
        // Searching inside the user's own notifications: someone else's id gives a 404
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url']);
    }

    // PATCH /notifications: mark all as read
    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
