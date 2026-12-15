<?php

namespace App\Http\Controllers\Site;

use App\Actions\Site\RecordCustomer;
use App\Enums\AssistanceLevel;
use App\Enums\ConsentType;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Mail\Events\ApplicationReceived;
use App\Models\Event;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventApplicationController extends Controller
{
    public function store(Request $request, RecordCustomer $customers, string $slug): RedirectResponse
    {
        $event = Event::query()->published()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'assistance' => ['required', Rule::enum(AssistanceLevel::class)],
            'message' => ['nullable', 'string', 'max:1400'],
            'guardian' => ['accepted'],
            'consent' => ['accepted'],
            'website' => ['nullable', 'max:0'],
        ]);

        if (! $event->isOpenForRegistration()) {
            throw ValidationException::withMessages(['email' => 'Registration for this event has closed.']);
        }

        $customer = $customers->handle(ConsentType::Privacy, 'event_application');
        $customers->handle(ConsentType::Guardian, 'event_application');

        $registration = DB::transaction(function () use ($event, $customer, $data) {
            // Lock the event row so two applicants can't take the last place at the same moment.
            $event = Event::query()->lockForUpdate()->findOrFail($event->id);

            if ($event->registrations()->where('customer_id', $customer->id)->exists()) {
                throw ValidationException::withMessages(['email' => 'You have already applied for this event.']);
            }

            $taken = $event->registrations()->whereIn('status', [RegistrationStatus::Applied, RegistrationStatus::Approved])->count();
            $full = $event->capacity !== null && $taken >= $event->capacity;

            return $event->registrations()->create([
                'customer_id' => $customer->id,
                'status' => $full ? RegistrationStatus::Waitlisted : RegistrationStatus::Applied,
                'waitlist_position' => $full ? $event->registrations()->where('status', RegistrationStatus::Waitlisted)->count() + 1 : null,
                'payment_status' => $event->isFree() ? RegistrationPaymentStatus::NotRequired : RegistrationPaymentStatus::Pending,
                'assistance' => AssistanceLevel::from($data['assistance']),
                'answers' => filled($data['message'] ?? null) ? ['message' => $data['message']] : null,
            ]);
        });

        Mailer::send($customer->email, new ApplicationReceived($registration->setRelation('event', $event)), $registration);

        return back()->with('form', 'application')->with('status', 'Registration status • '.$registration->status->label());
    }
}
