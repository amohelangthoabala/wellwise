<?php

use App\Enums\AssistanceLevel;
use App\Enums\EventStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Mail\Events\EventCancelled;
use App\Mail\Events\ParticipantConfirmed;
use App\Mail\Events\RegistrationApproved;
use App\Mail\Events\RegistrationDeclined;
use App\Models\Customer;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    $this->actingAs(User::factory()->create(['role' => UserRole::Events]));
});

/** @param  array<string, mixed>  $overrides */
function eventData(array $overrides = []): array
{
    return [
        'title' => 'Body Confidence Workshop',
        'slug' => 'body-confidence',
        'summary' => 'A morning for girls.',
        'description' => 'Details.',
        'timezone' => 'Africa/Maseru',
        'starts_at' => '2027-03-06T10:00',
        'ends_at' => '2027-03-06T12:00',
        'registration_deadline' => null,
        'is_online' => '0',
        'location' => 'Maseru Club',
        'capacity' => 2,
        'fee_zar' => 500,
        'eligibility' => null,
        'private_instructions' => 'Hall B, enter by the side gate.',
        'status' => 'published',
        'speakers' => [['name' => 'Dr M', 'role' => 'Nurse', 'bio' => ''], ['name' => '', 'role' => 'ignored']],
        ...$overrides,
    ];
}

function applicant(Event $event, string $email, RegistrationStatus $status = RegistrationStatus::Applied, AssistanceLevel $assistance = AssistanceLevel::None): EventRegistration
{
    return $event->registrations()->create([
        'customer_id' => Customer::query()->create(['email' => $email, 'name' => ucfirst(strtok($email, '@'))])->id,
        'status' => $status,
        'waitlist_position' => $status === RegistrationStatus::Waitlisted ? $event->registrations()->where('status', RegistrationStatus::Waitlisted)->count() + 1 : null,
        'payment_status' => $event->isFree() ? RegistrationPaymentStatus::NotRequired : RegistrationPaymentStatus::Pending,
        'assistance' => $assistance,
    ]);
}

/** @return list<class-string> */
function sentTo(string $email): array
{
    return EmailLog::query()->where('recipient', $email)->orderBy('id')->pluck('mailable')
        ->map(fn (string $name) => 'App\\Mail\\Events\\'.$name)->values()->all();
}

it('keeps events to owners and event staff', function () {
    $this->actingAs(User::factory()->create(['role' => UserRole::Orders]))->get('/admin/events')->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => UserRole::Owner]))->get('/admin/events')->assertOk();
});

it('creates an event in its own time zone, with speakers and a picture', function () {
    $this->post('/admin/events', eventData(['image' => UploadedFile::fake()->image('e.jpg', 800, 600)]))->assertRedirect();

    $event = Event::query()->where('slug', 'body-confidence')->sole();
    expect($event->starts_at?->utc()->format('Y-m-d H:i'))->toBe('2027-03-06 08:00')
        ->and($event->speakers()->pluck('name')->all())->toBe(['Dr M'])
        ->and($event->imageUrl())->toStartWith('/storage/events/');
    Storage::disk('public')->assertExists((string) $event->image);

    $this->get('/events/body-confidence')->assertOk();
});

it('will not publish without a date or venue', function () {
    $this->post('/admin/events', eventData(['starts_at' => null, 'location' => null]))
        ->assertSessionHasErrors(['starts_at', 'location']);

    $this->post('/admin/events', eventData(['is_online' => '1', 'location' => null]))->assertSessionHasNoErrors();
});

it('lists events with their registration counts', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    applicant($event, 'a@example.com');
    applicant($event, 'b@example.com', RegistrationStatus::Waitlisted);

    $this->get('/admin/events')->assertInertia(fn (Assert $page) => $page
        ->component('admin/events/index')
        ->where('events.data.0.applied', 1)
        ->where('events.data.0.waitlisted', 1));

    $this->get("/admin/events/{$event->id}/registrations?view=waitlisted")->assertInertia(fn (Assert $page) => $page
        ->has('registrations.data', 1)
        ->where('registrations.data.0.waitlistPosition', 1));
});

it('approves with fee help, then confirms once paid', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    $ann = applicant($event, 'ann@example.com', assistance: AssistanceLevel::Partial);

    $this->post("/admin/registrations/{$ann->id}/decision", ['decision' => 'approve', 'assistance_amount' => 200])->assertSessionHasNoErrors();
    $ann->refresh();
    expect($ann->status)->toBe(RegistrationStatus::Approved)
        ->and($ann->balanceDue())->toBe(300.0)
        ->and($ann->canSeePrivateDetails())->toBeFalse()
        ->and(sentTo('ann@example.com'))->toBe([RegistrationApproved::class]);

    $this->post("/admin/registrations/{$ann->id}/payment", ['method' => 'eft', 'reference' => 'FNB 1'])->assertSessionHasNoErrors();
    $ann->refresh();
    expect($ann->payment_status)->toBe(RegistrationPaymentStatus::Paid)
        ->and((float) $ann->payments()->sole()->amount)->toBe(300.0)
        ->and(sentTo('ann@example.com'))->toBe([RegistrationApproved::class, ParticipantConfirmed::class]);

    $this->post("/admin/registrations/{$ann->id}/payment", ['method' => 'eft', 'reference' => 'again'])->assertSessionHasErrors('registration');
});

it('confirms straight away when the whole fee is covered', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    $ann = applicant($event, 'ann@example.com', assistance: AssistanceLevel::Full);

    $this->post("/admin/registrations/{$ann->id}/decision", ['decision' => 'approve', 'assistance_amount' => 9999]);

    expect($ann->refresh()->payment_status)->toBe(RegistrationPaymentStatus::Waived)
        ->and((float) $ann->assistance_amount)->toBe(500.0)
        ->and(sentTo('ann@example.com'))->toBe([ParticipantConfirmed::class]);
});

it('never approves more people than there are places', function () {
    $event = Event::query()->create(eventData(['speakers' => null, 'capacity' => 1]));
    $first = applicant($event, 'a@example.com');
    $second = applicant($event, 'b@example.com', RegistrationStatus::Waitlisted);

    $this->post("/admin/registrations/{$first->id}/decision", ['decision' => 'approve']);
    $this->post("/admin/registrations/{$second->id}/decision", ['decision' => 'approve'])->assertSessionHasErrors('registration');

    $this->post("/admin/registrations/{$first->id}/decision", ['decision' => 'cancel', 'reason' => 'Withdrew']);
    $this->post("/admin/registrations/{$second->id}/decision", ['decision' => 'approve'])->assertSessionHasNoErrors();

    expect($first->refresh()->status)->toBe(RegistrationStatus::Cancelled)
        ->and($first->notes)->toBe('Withdrew')
        ->and($second->refresh()->status)->toBe(RegistrationStatus::Approved)
        ->and($second->waitlist_position)->toBeNull();
});

it('keeps the waitlist numbered and emails declined applicants', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    $a = applicant($event, 'a@example.com', RegistrationStatus::Waitlisted);
    $b = applicant($event, 'b@example.com', RegistrationStatus::Waitlisted);
    $c = applicant($event, 'c@example.com');

    $this->post("/admin/registrations/{$c->id}/decision", ['decision' => 'waitlist']);
    $this->post("/admin/registrations/{$a->id}/decision", ['decision' => 'decline', 'reason' => 'Too old for this group.']);

    expect($b->refresh()->waitlist_position)->toBe(1)
        ->and($c->refresh()->waitlist_position)->toBe(2)
        ->and(sentTo('a@example.com'))->toBe([RegistrationDeclined::class])
        ->and(sentTo('c@example.com'))->toBe([]);
});

it('marks attendance and exports approved participants', function () {
    $event = Event::query()->create(eventData(['speakers' => null, 'fee_zar' => 0]));
    $ann = applicant($event, 'ann@example.com');
    Customer::query()->whereKey($ann->customer_id)->update(['name' => '=HYPERLINK("x")']);
    applicant($event, 'bob@example.com');

    $this->post("/admin/registrations/{$ann->id}/decision", ['decision' => 'approve']);
    $this->patch("/admin/registrations/{$ann->id}/attended", ['attended' => true]);
    expect($ann->refresh()->attended)->toBeTrue();

    $csv = $this->get("/admin/events/{$event->id}/participants.csv")->streamedContent();
    expect($csv)->toContain("'=HYPERLINK")
        ->and($csv)->toContain('ann@example.com')
        ->and($csv)->not->toContain('bob@example.com');
});

it('emails everyone registered when an event is cancelled', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    applicant($event, 'a@example.com');
    applicant($event, 'b@example.com', RegistrationStatus::Declined);

    $data = eventData(['status' => 'cancelled']);
    $this->put("/admin/events/{$event->id}", $data)->assertSessionHasNoErrors();

    expect($event->refresh()->status)->toBe(EventStatus::Cancelled)
        ->and(sentTo('a@example.com'))->toBe([EventCancelled::class])
        ->and(sentTo('b@example.com'))->toBe([]);

    $this->put("/admin/events/{$event->id}", $data);
    expect(sentTo('a@example.com'))->toHaveCount(1);
});

it('deletes only events nobody registered for', function () {
    $event = Event::query()->create(eventData(['speakers' => null]));
    applicant($event, 'a@example.com');
    $this->delete("/admin/events/{$event->id}")->assertSessionHasErrors('event');

    $empty = Event::query()->create(eventData(['speakers' => null, 'slug' => 'empty']));
    $this->delete("/admin/events/{$empty->id}")->assertRedirect('/admin/events');
    expect(Event::query()->whereKey($empty->id)->exists())->toBeFalse();
});
