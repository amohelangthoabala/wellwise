<?php

namespace App\Http\Middleware;

use App\Enums\MailFolder;
use App\Models\MailThread;
use App\Support\Cart;
use App\Support\Market;
use App\Support\SiteData;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /** The public website uses its own template and stylesheet (resources/views/site.blade.php). */
    public function rootView(Request $request): string
    {
        return $this->isSite($request) ? 'site' : $this->rootView;
    }

    private function isSite(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        return $name === 'home' || str_starts_with($name, 'site.');
    }

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        // The site and the staff area load different stylesheets. A distinct version per template
        // makes Inertia do a full page load when a link crosses between them.
        return parent::version($request).($this->isSite($request) ? '-site' : '-app');
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // Which admin areas to show; the routes enforce the same rules.
                'can' => fn () => $request->user() ? [
                    'orders' => $request->user()->can('manage-orders'),
                    'events' => $request->user()->can('manage-events'),
                    'settings' => $request->user()->can('manage-settings'),
                    'content' => $request->user()->can('manage-content'),
                    'inbox' => $request->user()->can('manage-inbox'),
                ] : null,
            ],
            // Unread conversations, for the badge next to Inbox in the sidebar.
            'inboxUnread' => fn () => $request->user()?->can('manage-inbox')
                ? MailThread::query()->where('folder', MailFolder::Inbox)->where('is_unread', true)->count()
                : null,
            // Lets the browser subscribe this device to push notifications.
            'vapidPublicKey' => fn () => $request->user()?->can('manage-inbox') ? config('webpush.vapid.public_key') : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'site' => fn () => $this->isSite($request) ? [
                'settings' => SiteData::settings(),
                'market' => app(Market::class)->toArray(),
                'cartCount' => app(Cart::class)->count(),
            ] : null,
            'flash' => fn () => [
                'form' => $request->session()->get('form'),
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
