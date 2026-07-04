<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(30);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'All notifications marked as read.');
    }

    public function read(Request $request, string $id)
    {
        $note = $request->user()->notifications()->findOrFail($id);
        $note->markAsRead();

        return redirect($note->data['url'] ?? route('admin.notifications.index'));
    }
}
