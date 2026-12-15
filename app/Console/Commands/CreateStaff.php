<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;

/** Public sign-up is off: staff logins are created here, or later by the owner in the admin. */
#[Signature('staff:create {email} {--name= : Display name} {--role=owner : owner, orders or events}')]
#[Description('Create a staff login, or change the role of an existing one')]
class CreateStaff extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $role = UserRole::tryFrom((string) $this->option('role'));

        if ($role === null || Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Give a valid email and a role of owner, orders or events.');

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->update(['role' => $role]);
            $this->info("{$email} is now {$role->label()}.");

            return self::SUCCESS;
        }

        $secret = password(
            label: 'Password for the new login',
            required: true,
            validate: fn (string $value) => Validator::make(['password' => $value], ['password' => Password::defaults()])->errors()->first('password') ?: null,
        );

        $user = User::query()->create([
            'name' => $this->option('name') ?: str($email)->before('@')->headline()->toString(),
            'email' => $email,
            'role' => $role,
            'password' => $secret,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Created {$email} as {$role->label()}. They can sign in at ".route('login').' and should turn on two-factor authentication.');

        return self::SUCCESS;
    }
}
