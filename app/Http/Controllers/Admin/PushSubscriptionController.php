<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Notifications\TestPush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Turns push notifications on or off for the device a staff member is using. */
class PushSubscriptionController extends AdminController
{
    public function store(Request $request): Response
    {
        $data = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'in:aesgcm,aes128gcm'],
        ]);

        $this->user($request)->updatePushSubscription($data['endpoint'], $data['keys']['p256dh'], $data['keys']['auth'], $data['contentEncoding'] ?? 'aes128gcm');

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);

        $this->user($request)->deletePushSubscription($data['endpoint']);

        return response()->noContent();
    }

    /** Sends a notification to every device this person turned on, to check it works. */
    public function test(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        if (! $user->pushSubscriptions()->exists()) {
            $this->toast('Turn on notifications on this device first.', 'error');

            return back();
        }

        $user->notify(new TestPush);
        $this->toast('Test notification sent. It can take a few seconds to arrive.');

        return back();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
