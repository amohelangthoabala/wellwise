<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Enquiry;
use App\Models\EventRegistration;
use App\Models\MailThread;
use App\Models\Order;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAccess();

        $proxies = config('app.trusted_proxies');

        if (is_string($proxies) && $proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    }

    /**
     * Admin areas by staff role. The owner has every area; the frontend hides what a user cannot open.
     */
    protected function configureAccess(): void
    {
        Gate::define('manage-orders', fn (User $user) => $user->hasRole(UserRole::Orders));
        Gate::define('manage-events', fn (User $user) => $user->hasRole(UserRole::Events));
        Gate::define('manage-settings', fn (User $user) => $user->isOwner());
        Gate::define('manage-content', fn (User $user) => $user->isOwner());
        Gate::define('manage-inbox', fn (User $user) => $user->isOwner());
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // Store short names in polymorphic columns (payments.payable_type, email_logs.related_type)
        // instead of PHP class names, so renaming a class never breaks existing rows.
        Relation::enforceMorphMap([
            'customer' => Customer::class,
            'enquiry' => Enquiry::class,
            'event_registration' => EventRegistration::class,
            'mail_thread' => MailThread::class,
            'order' => Order::class,
            'user' => User::class,
        ]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
