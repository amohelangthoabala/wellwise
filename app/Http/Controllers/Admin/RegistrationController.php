<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\RegistrationDecisions;
use App\Enums\PaymentMethod;
use App\Enums\RegistrationPaymentStatus;
use App\Enums\RegistrationStatus;
use App\Models\EmailLog;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationController extends AdminController
{
    private const VIEWS = [
        'applied' => 'To review',
        'waitlisted' => 'Waitlist',
        'approved' => 'Approved',
        'closed' => 'Declined or cancelled',
        'all' => 'All',
    ];

    public function index(Request $request, Event $event): Response
    {
        $view = array_key_exists((string) $request->query('view'), self::VIEWS) ? (string) $request->query('view') : 'applied';

        $query = $event->registrations()->getQuery()->with('customer');
        $this->applyView($query, $view);
        $table = $this->sortTable($request, $query, ['created_at', 'waitlist_position'], $view === 'waitlisted' ? 'waitlist_position' : 'created_at', 'asc');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->whereHas('customer', fn (Builder $c) => $c
            ->where('name', 'like', "%{$table['search']}%")->orWhere('email', 'like', "%{$table['search']}%")));

        $event->setRelation('registrations', collect());

        return Inertia::render('admin/events/registrations', [
            'event' => [
                'id' => $event->id,
                'title' => $event->title,
                'startsAt' => $event->starts_at?->toIso8601String(),
                'capacity' => $event->capacity,
                'placesLeft' => $event->placesLeft(),
                'fee' => (float) $event->fee_zar,
            ],
            'registrations' => $query->paginate(50)->withQueryString()->through(fn (EventRegistration $r) => $this->row($r->setRelation('event', $event))),
            'query' => [...$table, 'view' => $view],
            'views' => collect(self::VIEWS)->map(function (string $label, string $key) use ($event) {
                $count = $event->registrations()->getQuery();
                $this->applyView($count, $key);

                return ['value' => $key, 'label' => $label, 'count' => $key === 'all' ? null : $count->count()];
            })->values(),
        ]);
    }

    public function show(EventRegistration $registration): Response
    {
        $registration->load('event', 'customer', 'decider', 'payments.verifier');

        return Inertia::render('admin/events/registration', [
            'registration' => [
                ...$this->row($registration),
                'phone' => $registration->customer->phone,
                'assistanceAmount' => (float) $registration->assistance_amount,
                'notes' => $registration->notes,
                'decidedBy' => $registration->decider?->name,
                'decidedAt' => $registration->decided_at?->toIso8601String(),
                'reference' => Event::paymentReference($registration),
                'payments' => $registration->payments->map(fn (Payment $p) => [
                    'id' => $p->id,
                    'method' => $p->method->label(),
                    'reference' => $p->reference,
                    'amount' => (float) $p->amount,
                    'by' => $p->verifier?->name,
                    'at' => $p->created_at?->toIso8601String(),
                ]),
                'emails' => EmailLog::query()->whereMorphedTo('related', $registration)->latest('id')->get()
                    ->map(fn (EmailLog $e) => ['id' => $e->id, 'subject' => $e->subject, 'status' => $e->status->value, 'error' => $e->last_error, 'at' => ($e->sent_at ?? $e->created_at)?->toIso8601String()]),
            ],
            'event' => [
                'id' => $registration->event->id,
                'title' => $registration->event->title,
                'fee' => (float) $registration->event->fee_zar,
                'capacity' => $registration->event->capacity,
                'placesLeft' => $registration->event->placesLeft(),
                'hasPrivateInstructions' => filled($registration->event->private_instructions),
            ],
            'paymentMethods' => collect(PaymentMethod::cases())->reject(fn (PaymentMethod $m) => in_array($m, [PaymentMethod::Card, PaymentMethod::Online], true))
                ->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()])->values(),
        ]);
    }

    public function decide(Request $request, EventRegistration $registration, RegistrationDecisions $decisions): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,waitlist,decline,cancel'],
            'assistance_amount' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $name = $registration->customer->name ?: $registration->customer->email;

        $staff = $request->user();
        $reason = $data['reason'] ?? null;

        [$act, $message] = match ($request->string('decision')->value()) {
            'approve' => [fn () => $decisions->approve($registration, (float) ($data['assistance_amount'] ?? 0), $staff), "{$name} approved and emailed."],
            'waitlist' => [fn () => $decisions->waitlist($registration, $staff), "{$name} moved to the waitlist."],
            'decline' => [fn () => $decisions->decline($registration, RegistrationStatus::Declined, $reason, $staff), "{$name} declined and emailed."],
            'cancel' => [fn () => $decisions->decline($registration, RegistrationStatus::Cancelled, $reason, $staff), "{$name}’s place cancelled."],
            default => abort(422),
        };

        $act();
        $this->toast($message);

        return back();
    }

    public function payment(Request $request, EventRegistration $registration, RegistrationDecisions $decisions): RedirectResponse
    {
        $data = $request->validate([
            'waive' => ['boolean'],
            'method' => ['exclude_if:waive,true', 'required', Rule::enum(PaymentMethod::class)],
            'reference' => ['exclude_if:waive,true', 'required', 'string', 'max:128'],
        ]);

        if ($request->boolean('waive')) {
            $decisions->waive($registration, $request->user());
            $this->toast('Fee waived. The participant has been sent the joining details.');
        } else {
            $decisions->recordPayment($registration, PaymentMethod::from($data['method']), $data['reference'], $request->user());
            $this->toast('Payment recorded. The participant has been sent the joining details.');
        }

        return back();
    }

    public function attended(Request $request, EventRegistration $registration): RedirectResponse
    {
        abort_unless($registration->status === RegistrationStatus::Approved, 422, 'Only approved participants can be marked as attended.');
        $registration->update(['attended' => $request->boolean('attended')]);

        return back();
    }

    /** Approved participants as a spreadsheet, for the register on the day. */
    public function export(Event $event): StreamedResponse
    {
        $rows = $event->registrations()->with('customer')->where('status', RegistrationStatus::Approved)->oldest()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Name', 'Email', 'Phone', 'Payment', 'Assistance (ZAR)', 'Attended']);

            foreach ($rows as $r) {
                // A leading quote stops spreadsheet apps treating names like "=SUM(...)" as formulas.
                $cells = [$r->customer->name, $r->customer->email, $r->customer->phone, $r->payment_status->label(), $r->assistance_amount, $r->attended ? 'Yes' : 'No'];
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, $cells));
            }

            fclose($out);
        }, str($event->slug)->append('-participants.csv')->toString(), ['Content-Type' => 'text/csv']);
    }

    /** @return array<string, mixed> */
    private function row(EventRegistration $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->customer->name,
            'email' => $r->customer->email,
            'applied' => $r->created_at?->toIso8601String(),
            'status' => $r->status->value,
            'statusLabel' => $r->status->label(),
            'payment' => $r->payment_status->value,
            'paymentLabel' => $r->payment_status->label(),
            'assistance' => $r->assistance->value,
            'assistanceLabel' => $r->assistance->label(),
            'balance' => $r->status === RegistrationStatus::Approved ? $r->balanceDue() : null,
            'owing' => $r->status === RegistrationStatus::Approved && $r->payment_status === RegistrationPaymentStatus::Pending,
            'waitlistPosition' => $r->waitlist_position,
            'attended' => $r->attended,
            'message' => is_array($r->answers) ? ($r->answers['message'] ?? null) : null,
        ];
    }

    /** @param  Builder<EventRegistration>  $query */
    private function applyView(Builder $query, string $view): void
    {
        match ($view) {
            'applied' => $query->where('status', RegistrationStatus::Applied),
            'waitlisted' => $query->where('status', RegistrationStatus::Waitlisted),
            'approved' => $query->where('status', RegistrationStatus::Approved),
            'closed' => $query->whereIn('status', [RegistrationStatus::Declined, RegistrationStatus::Cancelled]),
            default => null,
        };
    }
}
