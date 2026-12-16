<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Mail\Staff\StaffInvite;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The owner's list of who can sign in to the admin. New staff get an email with a link to
 * set their own password, so nobody has to share one. Removing someone takes away their
 * role but keeps their name on the orders and emails they handled.
 */
class StaffController extends AdminController
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/staff/index', [
            'staff' => User::query()->whereNotNull('role')->orderBy('name')->get()->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->value,
                'joined' => $user->email_verified_at !== null,
                'twoFactor' => $user->two_factor_confirmed_at !== null,
                'isYou' => $user->is($request->user()),
            ])->all(),
            'roles' => array_map(fn (UserRole $role) => ['value' => $role->value, 'label' => $role->label(), 'description' => self::describe($role)], UserRole::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);
        $email = Str::lower(trim($data['email']));
        $user = User::query()->where('email', $email)->first();

        if ($user?->role !== null) {
            throw ValidationException::withMessages(['email' => "{$email} already has access."]);
        }

        if ($user !== null) {
            // A past staff member, or someone with a customer login: give them access again.
            $user->update(['name' => $data['name'], 'role' => $data['role']]);
            $this->toast("{$user->name} has access again and can sign in with their existing password.");

            return back();
        }

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $email,
            'role' => $data['role'],
            // Unusable until they choose their own from the invite.
            'password' => Str::password(64),
        ]);

        Mailer::send($user->email, new StaffInvite($user, $request->user()?->name), $user);
        $this->toast("Invite sent to {$user->email}.");

        return back();
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->assertCanChange($request, $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $user->update($data);
        $this->toast("{$user->name} saved.");

        return back();
    }

    public function invite(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === null, 404);

        Mailer::send($user->email, new StaffInvite($user, $request->user()?->name), $user);
        $this->toast("Invite sent to {$user->email} again.");

        return back();
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->assertCanChange($request, $user);

        $user->update(['role' => null]);
        // Signed-in sessions end at once.
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $this->toast("{$user->name} no longer has access.");

        return back();
    }

    private function assertCanChange(Request $request, User $user): void
    {
        abort_if($user->role === null, 404);

        if ($user->is($request->user())) {
            throw ValidationException::withMessages(['staff' => 'You cannot change your own access. Ask another owner.']);
        }
    }

    private static function describe(UserRole $role): string
    {
        return match ($role) {
            UserRole::Owner => 'Everything, including settings, staff, the inbox and the sales report.',
            UserRole::Orders => 'Orders, products, discount codes and enquiries.',
            UserRole::Events => 'Events, registrations and enquiries.',
        };
    }
}
