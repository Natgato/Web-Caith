<?php

namespace App\Http\Controllers;

use App\Models\SiteNotification;
use App\Services\NotificationCenter;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request, NotificationCenter $center)
    {
        return response()->json($center->feed($request->user()))->header('Cache-Control', 'private, no-store');
    }

    public function read(Request $request, int $id)
    {
        $notice = SiteNotification::where('user_id', $request->user()->id)->findOrFail($id);
        if (!$notice->read_at) $notice->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function readAll(Request $request)
    {
        $data = $request->validate(['through' => ['required', 'integer', 'min:0']]);
        SiteNotification::where('user_id', $request->user()->id)->where('id', '<=', $data['through'])
            ->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
