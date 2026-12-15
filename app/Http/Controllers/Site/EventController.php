<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\SiteData;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('site/events/index', [
            'events' => Event::query()->published()->where('starts_at', '>', now())->orderBy('starts_at')->get()
                ->map(fn (Event $e) => SiteData::event($e))->all(),
        ]);
    }

    public function show(string $slug): Response
    {
        $event = Event::query()->published()->with('speakers')->where('slug', $slug)->firstOrFail();

        return Inertia::render('site/events/show', [
            'event' => SiteData::event($event, full: true),
        ]);
    }
}
