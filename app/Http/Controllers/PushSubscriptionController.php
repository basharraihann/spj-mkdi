<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PushSubscriptionController extends Controller
{
    /** Public key VAPID untuk subscribe di browser. */
    public function key()
    {
        return response()->json(['key' => config('webpush.vapid.public_key')]);
    }

    /** Simpan subscription perangkat ini untuk user yang login. */
    public function simpan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:500'],
            'keys.auth' => ['required', 'string'],
            'keys.p256dh' => ['required', 'string'],
            'contentEncoding' => ['nullable', 'string', 'max:20'],
        ]);

        $request->user()->updatePushSubscription(
            $data['endpoint'],
            $data['keys']['p256dh'],
            $data['keys']['auth'],
            $data['contentEncoding'] ?? 'aesgcm'
        );

        return response()->json(['ok' => true]);
    }

    /** Hapus subscription perangkat ini. */
    public function hapus(Request $request)
    {
        $data = $request->validate(['endpoint' => ['required', 'url', 'max:500']]);

        $request->user()->deletePushSubscription($data['endpoint']);

        return response()->json(['ok' => true]);
    }
}