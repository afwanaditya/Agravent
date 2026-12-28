<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifikasi.index', [
            'notifications' => $request->user()->inboxNotifications()->orderByDesc('id_notifikasi')->paginate(15),
        ]);
    }

    public function open(Request $request, Notification $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->id_user === $request->user()->id_user, 403, 'Notifikasi ini bukan milik Anda.');

        $notifikasi->update(['sudah_dibaca' => true]);

        return redirect()->to($notifikasi->targetUrl());
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->inboxNotifications()->unread()->update(['sudah_dibaca' => true]);

        return redirect()->route('notifikasi.index')->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
