<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnquiryActivityKind;
use App\Enums\EnquiryStatus;
use App\Enums\EnquiryType;
use App\Mail\Enquiries\EnquiryReply;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\EnquiryActivity;
use App\Models\User;
use App\Support\Mailer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The shared inbox for contact, bulk order, partnership and volunteer forms. Open to all staff. */
class EnquiryController extends AdminController
{
    private const VIEWS = [
        'open' => 'Open',
        'mine' => 'Assigned to me',
        'won' => 'Won',
        'closed' => 'Closed',
        'all' => 'All',
    ];

    private const OPEN = [EnquiryStatus::New, EnquiryStatus::InProgress, EnquiryStatus::Quoted];

    public function index(Request $request): Response
    {
        $view = array_key_exists((string) $request->query('view'), self::VIEWS) ? (string) $request->query('view') : 'open';
        $user = $request->user();

        $query = Enquiry::query()->with('customer', 'assignee');
        $this->applyView($query, $view, $user);
        $table = $this->sortTable($request, $query, ['created_at', 'updated_at'], 'created_at');

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('organisation', 'like', "%{$table['search']}%")
            ->orWhere('message', 'like', "%{$table['search']}%")
            ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', "%{$table['search']}%")->orWhere('email', 'like', "%{$table['search']}%"))));
        $query->when(EnquiryType::tryFrom((string) $request->query('type')), fn (Builder $q, EnquiryType $t) => $q->where('type', $t));

        return Inertia::render('admin/enquiries/index', [
            'enquiries' => $query->paginate(25)->withQueryString()->through(fn (Enquiry $e) => [
                'id' => $e->id,
                'from' => $e->customer->name ?: $e->customer->email,
                'email' => $e->customer->email,
                'organisation' => $e->organisation,
                'type' => $e->type->value,
                'typeLabel' => $e->type->label(),
                'status' => $e->status->value,
                'statusLabel' => $e->status->label(),
                'preview' => str((string) $e->message)->squish()->limit(90)->toString(),
                'assignee' => $e->assignee?->name,
                'received' => $e->created_at?->toIso8601String(),
            ]),
            'query' => [...$request->only('type'), ...$table, 'view' => $view],
            'views' => collect(self::VIEWS)->map(function (string $label, string $key) use ($user) {
                $count = Enquiry::query();
                $this->applyView($count, $key, $user);

                return ['value' => $key, 'label' => $label, 'count' => in_array($key, ['open', 'mine'], true) ? $count->count() : null];
            })->values(),
            'types' => $this->options(EnquiryType::cases()),
        ]);
    }

    public function show(Enquiry $enquiry): Response
    {
        $enquiry->load('customer', 'assignee', 'activities.user');
        $customer = $enquiry->customer;

        return Inertia::render('admin/enquiries/show', [
            'enquiry' => [
                'id' => $enquiry->id,
                'type' => $enquiry->type->value,
                'typeLabel' => $enquiry->type->label(),
                'status' => $enquiry->status->value,
                'statusLabel' => $enquiry->status->label(),
                'organisation' => $enquiry->organisation,
                'message' => $enquiry->message,
                'details' => collect($enquiry->details ?? [])->map(fn ($value, string $key) => [
                    'label' => $this->detailLabel($key),
                    'value' => (string) $value,
                ])->values(),
                'quoteAmount' => $enquiry->quote_amount,
                'quoteCurrency' => $enquiry->quote_currency ?? 'ZAR',
                'assignedTo' => $enquiry->assigned_to,
                'received' => $enquiry->created_at?->toIso8601String(),
                'customer' => ['name' => $customer->name, 'email' => $customer->email, 'phone' => $customer->phone],
                'others' => $customer->enquiries()->whereKeyNot($enquiry->id)->latest()->limit(10)->get()
                    ->map(fn (Enquiry $e) => ['id' => $e->id, 'typeLabel' => $e->type->label(), 'statusLabel' => $e->status->label(), 'received' => $e->created_at?->toIso8601String()]),
                'activity' => $enquiry->activities->map(fn (EnquiryActivity $a) => [
                    'id' => $a->id,
                    'kind' => $a->kind->value,
                    'subject' => $a->subject,
                    'body' => $a->body,
                    'by' => $a->user?->name,
                    'at' => $a->created_at?->toIso8601String(),
                ]),
                'emailsFailed' => EmailLog::query()->whereMorphedTo('related', $enquiry)->whereIn('status', ['failed', 'bounced'])->count(),
            ],
            'statuses' => $this->options(EnquiryStatus::cases()),
            'staff' => User::query()->whereNotNull('role')->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name]),
            'replySubject' => 'Re: your '.strtolower($enquiry->type->label()).' enquiry to WellWise',
        ]);
    }

    /** Status, owner and (for bulk orders) the quoted amount. Each change is written to the history. */
    public function update(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(EnquiryStatus::class)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->whereNotNull('role')],
            'quote_amount' => ['nullable', 'numeric', 'min:0', 'max:100000000', 'required_if:status,quoted'],
            'quote_currency' => ['nullable', Rule::in(['ZAR', 'LSL'])],
        ], ['quote_amount.required_if' => 'Enter the amount you quoted.']);

        $before = $this->describe($enquiry);
        $enquiry->update([
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'quote_amount' => $data['quote_amount'] ?? null,
            'quote_currency' => filled($data['quote_amount'] ?? null) ? ($data['quote_currency'] ?? 'ZAR') : null,
        ]);
        $enquiry->load('assignee');

        $changes = array_diff_assoc($this->describe($enquiry), $before);

        if ($changes !== []) {
            $enquiry->record(EnquiryActivityKind::Change, implode(' · ', $changes), $request->user());
        }

        $this->toast('Enquiry updated.');

        return back();
    }

    public function note(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);
        $enquiry->record(EnquiryActivityKind::Note, trim($data['body']), $request->user());
        $enquiry->touch();

        $this->toast('Note added.');

        return back();
    }

    /** Emails the sender from the admin, keeps a copy in the history and moves a new enquiry on. */
    public function reply(Request $request, Enquiry $enquiry): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:10000'],
        ]);

        Mailer::send($enquiry->customer->email, new EnquiryReply($data['subject'], trim($data['body'])), $enquiry);
        $enquiry->record(EnquiryActivityKind::Reply, trim($data['body']), $request->user(), $data['subject']);

        if ($enquiry->status === EnquiryStatus::New) {
            $enquiry->update(['status' => EnquiryStatus::InProgress, 'assigned_to' => $enquiry->assigned_to ?? $request->user()?->id]);
        } else {
            $enquiry->touch();
        }

        $this->toast("Reply sent to {$enquiry->customer->email}.");

        return back();
    }

    /** @return array<string, string> readable values of the fields staff can change */
    private function describe(Enquiry $enquiry): array
    {
        return [
            'status' => "Status: {$enquiry->status->label()}",
            'assignee' => 'Assigned to '.($enquiry->assignee->name ?? 'nobody'),
            'quote' => $enquiry->quote_amount === null ? 'No quote' : "Quoted {$enquiry->quote_currency} ".number_format((float) $enquiry->quote_amount, 2),
        ];
    }

    /** @param  Builder<Enquiry>  $query */
    private function applyView(Builder $query, string $view, ?User $user): void
    {
        match ($view) {
            'open' => $query->whereIn('status', self::OPEN),
            'mine' => $query->whereIn('status', self::OPEN)->where('assigned_to', $user?->id),
            'won' => $query->where('status', EnquiryStatus::Won),
            'closed' => $query->where('status', EnquiryStatus::Closed),
            default => null,
        };
    }

    private function detailLabel(string $key): string
    {
        return match ($key) {
            'date' => 'Needed by',
            'quantity' => 'Copies',
            'beneficiaries' => 'For',
            'interest' => 'Interested in',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    /**
     * @param  list<EnquiryType|EnquiryStatus>  $cases
     * @return list<array{value: string, label: string}>
     */
    private function options(array $cases): array
    {
        return array_map(fn (EnquiryType|EnquiryStatus $c) => ['value' => $c->value, 'label' => $c->label()], $cases);
    }
}
