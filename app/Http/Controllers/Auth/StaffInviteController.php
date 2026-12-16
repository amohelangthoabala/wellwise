<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\Staff\StaffInvite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Where a new staff member lands from their invite email to choose a password. */
class StaffInviteController extends Controller
{
    public function show(Request $request, User $user): Response|RedirectResponse
    {
        if (! $this->valid($request, $user)) {
            return $this->expired();
        }

        return Inertia::render('auth/accept-invite', [
            'name' => $user->name,
            'email' => $user->email,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        if (! $this->valid($request, $user)) {
            return $this->expired();
        }

        $request->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $user->forceFill([
            'password' => $request->string('password')->toString(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function valid(Request $request, User $user): bool
    {
        return $request->hasValidSignature()
            && $user->role !== null
            && hash_equals(StaffInvite::version($user), (string) $request->query('v'));
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route('login')->with('status', 'That invite link has already been used or is no longer valid. Sign in, or ask the owner to send a new invite.');
    }
}
