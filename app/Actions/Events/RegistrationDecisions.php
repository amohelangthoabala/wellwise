<?php

namespace App\Actions\Events;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Mail\Events\ParticipantConfirmed;
use App\Mail\Events\RegistrationApproved;
use App\Mail\Events\RegistrationDeclined;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff decisions on event applications. Each one locks the event so capacity and the
 * waitlist stay correct, records who decided, and emails the applicant where it matters.
 */
class RegistrationDecisions
{
    /**
     * Gives the applicant a place. Assistance (in ZAR) reduces the fee; when nothing is left to pay
     * the participant is confirmed straight away and receives the joining details.
     *
     * @throws ValidationException
     */
    public function approve(EventRegistration $registration, float $assistanceAmount, ?User $staff = null): EventRegistration
    {
        return $this->locked($registration, function (EventRegistration $registration, Event $event) use ($assistanceAmount, $staff) {
            if (! in_array($registration->status, [RegistrationStatus::Applied, RegistrationStatus::Waitlisted], true)) {
                throw ValidationException::withMessages(['registration' => "This application is already {$registration->status->label()}."]);
            }

            if ($event->capacity !== null && $event->registrations()->where('status', RegistrationStatus::Approved)->count() >= $event->capacity) {
                throw ValidationException::withMessages(['registration' => 'The event is full. Raise the number of places on the event, or cancel someone else’s place first.']);
            }

            $fee = (float) $event->fee_zar;
            $assistance = min(max(0, $assistanceAmount), $fee);

            $registration->update([
                'status' => RegistrationStatus::Approved,
                'waitlist_position' => null,
                'assistance_amount' => $assistance,
                'payment_status' => match (true) {
                    $fee === 0.0 => RegistrationPaymentStatus::NotRequired,
                    $assistance >= $fee => RegistrationPaymentStatus::Waived,
                    default => RegistrationPaymentStatus::Pending,
                },
                'decided_by' => $staff?->id,
                'decided_at' => now(),
            ]);

            $this->renumberWaitlist($event);
            $this->notify($registration);

            return $registration;
        });
    }

    /** @throws ValidationException */
    public function waitlist(EventRegistration $registration, ?User $staff = null): EventRegistration
    {
        return $this->locked($registration, function (EventRegistration $registration, Event $event) use ($staff) {
            if ($registration->status === RegistrationStatus::Waitlisted) {
                return $registration;
            }

            $registration->update([
                'status' => RegistrationStatus::Waitlisted,
                'waitlist_position' => (int) $event->registrations()->max('waitlist_position') + 1,
                'decided_by' => $staff?->id,
                'decided_at' => now(),
            ]);

            return $registration;
        });
    }

    /** Declines an application, or withdraws a place (the applicant asked, or did not pay). */
    public function decline(EventRegistration $registration, RegistrationStatus $status, ?string $reason, ?User $staff = null): EventRegistration
    {
        return $this->locked($registration, function (EventRegistration $registration, Event $event) use ($status, $reason, $staff) {
            $registration->update([
                'status' => $status,
                'waitlist_position' => null,
                'notes' => trim(implode("\n", array_filter([$registration->notes, $reason]))) ?: null,
                'decided_by' => $staff?->id,
                'decided_at' => now(),
            ]);

            $this->renumberWaitlist($event);

            if ($status === RegistrationStatus::Declined) {
                Mailer::send($registration->customer->email, new RegistrationDeclined($registration, $reason), $registration);
            }

            return $registration;
        });
    }

    /** Records a fee payment staff have seen clear, and confirms an approved participant. */
    public function recordPayment(EventRegistration $registration, PaymentMethod $method, string $reference, ?User $staff = null): EventRegistration
    {
        return $this->locked($registration, function (EventRegistration $registration) use ($method, $reference, $staff) {
            $this->assertOwing($registration);

            $registration->payments()->create([
                'method' => $method,
                'reference' => $reference,
                'amount' => $registration->balanceDue(),
                'currency' => 'ZAR',
                'status' => PaymentStatus::Verified,
                'verified_by' => $staff?->id,
                'verified_at' => now(),
            ]);

            $registration->update(['payment_status' => RegistrationPaymentStatus::Paid]);
            $this->notify($registration);

            return $registration;
        });
    }

    /** Full assistance after approval: nothing more to pay. */
    public function waive(EventRegistration $registration, ?User $staff = null): EventRegistration
    {
        return $this->locked($registration, function (EventRegistration $registration) use ($staff) {
            $this->assertOwing($registration);

            $registration->update([
                'payment_status' => RegistrationPaymentStatus::Waived,
                'assistance_amount' => $registration->event->fee_zar,
                'decided_by' => $staff?->id,
            ]);
            $this->notify($registration);

            return $registration;
        });
    }

    /**
     * @template T
     *
     * @param  callable(EventRegistration, Event): T  $callback
     * @return T
     */
    private function locked(EventRegistration $registration, callable $callback): mixed
    {
        return DB::transaction(function () use ($registration, $callback) {
            $event = Event::query()->lockForUpdate()->findOrFail($registration->event_id);
            $registration = EventRegistration::query()->with('customer')->lockForUpdate()->findOrFail($registration->id);
            $registration->setRelation('event', $event);

            return $callback($registration, $event);
        });
    }

    /** @throws ValidationException */
    private function assertOwing(EventRegistration $registration): void
    {
        if ($registration->payment_status !== RegistrationPaymentStatus::Pending || $registration->balanceDue() <= 0) {
            throw ValidationException::withMessages(['registration' => 'Nothing is owed on this registration.']);
        }
    }

    /** Approved and nothing owed: send joining details. Approved with a balance: send how to pay. */
    private function notify(EventRegistration $registration): void
    {
        if ($registration->status !== RegistrationStatus::Approved) {
            return;
        }

        $mail = $registration->canSeePrivateDetails()
            ? new ParticipantConfirmed($registration)
            : new RegistrationApproved($registration);

        Mailer::send($registration->customer->email, $mail, $registration);
    }

    private function renumberWaitlist(Event $event): void
    {
        $event->registrations()->where('status', RegistrationStatus::Waitlisted)->orderBy('waitlist_position')->orderBy('id')->get()
            ->each(fn (EventRegistration $r, int $i) => $r->update(['waitlist_position' => $i + 1]));
    }
}
