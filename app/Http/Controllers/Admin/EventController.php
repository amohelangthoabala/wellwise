<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Admin\EventRequest;
use App\Mail\Events\EventCancelled;
use App\Models\Event;
use App\Models\EventSpeaker;
use App\Support\Mailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends AdminController
{
    public function index(Request $request): Response
    {
        $query = Event::query()->withCount([
            'registrations as applied_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::Applied),
            'registrations as approved_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::Approved),
            'registrations as waitlisted_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::Waitlisted),
        ]);
        $table = $this->sortTable($request, $query, ['starts_at', 'title'], 'starts_at', 'asc');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where('title', 'like', "%{$table['search']}%"));
        $query->when(EventStatus::tryFrom((string) $request->query('status')), fn (Builder $q, EventStatus $s) => $q->where('status', $s));
        $query->when($request->query('when') === 'upcoming', fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '>=', now())));
        $query->when($request->query('when') === 'past', fn (Builder $q) => $q->where('starts_at', '<', now()));

        return Inertia::render('admin/events/index', [
            'events' => $query->paginate(25)->withQueryString()->through(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'startsAt' => $event->starts_at?->toIso8601String(),
                'where' => $event->is_online ? 'Online' : $event->location,
                'fee' => (float) $event->fee_zar,
                'capacity' => $event->capacity,
                'applied' => $event->getAttribute('applied_count'),
                'approved' => $event->getAttribute('approved_count'),
                'waitlisted' => $event->getAttribute('waitlisted_count'),
                'status' => $event->status->value,
                'statusLabel' => $event->status->label(),
            ]),
            'query' => [...$request->only('status', 'when'), ...$table],
            'statuses' => $this->statuses(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/events/create', [
            'statuses' => $this->statuses(),
            'timezones' => EventRequest::TIMEZONES,
        ]);
    }

    public function store(EventRequest $request): RedirectResponse
    {
        $event = DB::transaction(function () use ($request) {
            $event = Event::query()->create($this->attributes($request));
            $this->saveSpeakers($event, $request);

            return $event;
        });

        $this->toast("{$event->title} created.");

        return to_route('admin.events.edit', $event);
    }

    public function edit(Event $event): Response
    {
        $event->load('speakers');
        $tz = $event->timezone;

        return Inertia::render('admin/events/edit', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'summary' => $event->summary,
                'description' => $event->description,
                'timezone' => $tz,
                'starts_at' => $event->starts_at?->timezone($tz)->format('Y-m-d\TH:i'),
                'ends_at' => $event->ends_at?->timezone($tz)->format('Y-m-d\TH:i'),
                'registration_deadline' => $event->registration_deadline?->timezone($tz)->format('Y-m-d\TH:i'),
                'is_online' => $event->is_online,
                'location' => $event->location,
                'capacity' => $event->capacity,
                'fee_zar' => $event->fee_zar,
                'eligibility' => $event->eligibility,
                'private_instructions' => $event->private_instructions,
                'image' => $event->imageUrl(),
                'status' => $event->status->value,
                'speakers' => $event->speakers->map(fn (EventSpeaker $s) => $s->only(['name', 'role', 'bio']))->values(),
                'url' => route('site.events.show', $event->slug),
                'registrations' => $event->registrations()->count(),
            ],
            'statuses' => $this->statuses(),
            'timezones' => EventRequest::TIMEZONES,
        ]);
    }

    public function update(EventRequest $request, Event $event): RedirectResponse
    {
        $wasCancelled = $event->status === EventStatus::Cancelled;

        DB::transaction(function () use ($request, $event) {
            $event->update($this->attributes($request, $event));
            $this->saveSpeakers($event, $request);
        });

        if (! $wasCancelled && $event->status === EventStatus::Cancelled) {
            $count = $this->cancelRegistrations($event);
            $this->toast("{$event->title} cancelled. {$count} registered ".str('person')->plural($count).' emailed.');
        } else {
            $this->toast('Event saved.');
        }

        return to_route('admin.events.edit', $event);
    }

    /** Only events nobody registered for can be deleted; others are cancelled instead. */
    public function destroy(Event $event): RedirectResponse
    {
        if ($event->registrations()->exists()) {
            throw ValidationException::withMessages(['event' => 'People have registered for this event, so it cannot be deleted. Set it to Cancelled instead.']);
        }

        if ($event->image && ! str_starts_with($event->image, 'https://')) {
            Storage::disk('public')->delete($event->image);
        }

        $event->delete();
        $this->toast("{$event->title} deleted.");

        return to_route('admin.events.index');
    }

    /** @return array<string, mixed> */
    private function attributes(EventRequest $request, ?Event $event = null): array
    {
        $data = $request->safe()->except(['speakers', 'image', 'remove_image']);
        $tz = (string) $data['timezone'];

        foreach (['starts_at', 'ends_at', 'registration_deadline'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? Carbon::parse((string) $data[$field], $tz)->utc() : null;
        }

        $old = $event?->image;

        if ($request->hasFile('image') || $request->boolean('remove_image')) {
            if ($old && ! str_starts_with($old, 'https://')) {
                Storage::disk('public')->delete($old);
            }

            $data['image'] = $request->file('image')?->store('events', 'public') ?: null;
        }

        return $data;
    }

    private function saveSpeakers(Event $event, EventRequest $request): void
    {
        $event->speakers()->delete();

        foreach (array_values((array) $request->validated('speakers', [])) as $sort => $speaker) {
            $event->speakers()->create([...$speaker, 'sort' => $sort]);
        }
    }

    /** Ends every open registration and tells the people involved. */
    private function cancelRegistrations(Event $event): int
    {
        $open = $event->registrations()->with('customer')
            ->whereIn('status', [RegistrationStatus::Applied, RegistrationStatus::Waitlisted, RegistrationStatus::Approved])->get();

        foreach ($open as $registration) {
            $registration->update(['status' => RegistrationStatus::Cancelled, 'waitlist_position' => null, 'notes' => trim($registration->notes."\nEvent cancelled")]);
            Mailer::send($registration->customer->email, new EventCancelled($registration->setRelation('event', $event)), $registration);
        }

        return $open->count();
    }

    /** @return list<array{value: string, label: string}> */
    private function statuses(): array
    {
        return array_map(fn (EventStatus $s) => ['value' => $s->value, 'label' => $s->label()], EventStatus::cases());
    }
}
