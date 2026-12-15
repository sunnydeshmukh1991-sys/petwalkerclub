<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $items = $request->user()->appNotifications()->latest()->limit(30)->get();
        $request->user()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);
        if ($request->expectsJson()) return response()->json(['data' => $items]);
        return view('notifications', ['items' => $items]);
    }

    public function unread(Request $request)
    {
        return response()->json(['count' => $request->user()->appNotifications()->whereNull('read_at')->count()]);
    }

    public function fcmToken(Request $request)
    {
        $request->validate(['token' => 'required|string|max:512']);
        $request->user()->update(['fcm_token' => $request->token]);
        return response()->json(['ok' => true]);
    }
}
