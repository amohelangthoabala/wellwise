<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailStatus;
use App\Models\EmailLog;
use App\Models\Enquiry;
use App\Models\EventRegistration;
use App\Models\MailThread;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Every email the site has sent or tried to send, with failures and a way to send them again. */
class EmailLogController extends AdminController
{
    public function index(Request $request): Response
    {
        $query = EmailLog::query()->with('related');
        $table = $this->sortTable($request, $query, ['created_at', 'recipient'], 'created_at');
        $status = EmailStatus::tryFrom((string) $request->query('status'));

        $query->when($table['search'] !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('recipient', 'like', "%{$table['search']}%")
            ->orWhere('subject', 'like', "%{$table['search']}%")));
        $query->when($status, fn (Builder $q, EmailStatus $s) => $q->where('status', $s));
        $query->when($request->filled('kind'), fn (Builder $q) => $q->where('mailable', $request->query('kind')));

        return Inertia::render('admin/emails/index', [
            'emails' => $query->paginate(50)->withQueryString()->through(fn (EmailLog $email) => [
                'id' => $email->id,
                'recipient' => $email->recipient,
                'subject' => $email->subject,
                'kind' => self::kindLabel($email->mailable),
                'status' => $email->status->value,
                'statusLabel' => $email->status->label(),
                'attempts' => $email->attempts,
                'error' => $email->last_error,
                'canResend' => $email->status === EmailStatus::Failed && $email->failed_job !== null,
                'related' => $this->related($email->related),
                'at' => ($email->sent_at ?? $email->created_at)?->toIso8601String(),
            ]),
            'query' => [...$request->only('status', 'kind'), ...$table],
            'counts' => [
                'failed' => EmailLog::query()->where('status', EmailStatus::Failed)->count(),
                'bounced' => EmailLog::query()->where('status', EmailStatus::Bounced)->where('created_at', '>=', now()->subDays(30))->count(),
                'queued' => EmailLog::query()->where('status', EmailStatus::Queued)->where('created_at', '<', now()->subMinutes(15))->count(),
            ],
            'statuses' => collect(EmailStatus::cases())->map(fn (EmailStatus $s) => ['value' => $s->value, 'label' => $s->label()])->all(),
            'kinds' => EmailLog::query()->distinct()->orderBy('mailable')->pluck('mailable')
                ->map(fn (string $kind) => ['value' => $kind, 'label' => self::kindLabel($kind)])->all(),
        ]);
    }

    /** Puts a failed email back on the queue, exactly as it was first written. */
    public function resend(EmailLog $email, FailedJobProviderInterface $failer): RedirectResponse
    {
        if ($email->status !== EmailStatus::Failed || $email->failed_job === null || $failer->find($email->failed_job) === null) {
            throw ValidationException::withMessages(['email' => 'This email can no longer be sent again from here. Send the customer a fresh message instead.']);
        }

        $email->update(['status' => EmailStatus::Queued, 'last_error' => null]);
        Artisan::call('queue:retry', ['id' => [$email->failed_job]]);
        $email->update(['failed_job' => null]);

        $this->toast("Sending again to {$email->recipient}.");

        return back();
    }

    /** "OrderOnItsWay" becomes "Order on its way". */
    public static function kindLabel(string $mailable): string
    {
        return Str::ucfirst(Str::lower(Str::headline($mailable)));
    }

    /** @return array{label: string, href: string}|null */
    private function related(?Model $related): ?array
    {
        return match (true) {
            $related instanceof Order => ['label' => "Order {$related->number}", 'href' => "/admin/orders/{$related->number}"],
            $related instanceof Enquiry => ['label' => 'Enquiry', 'href' => "/admin/enquiries/{$related->id}"],
            $related instanceof EventRegistration => ['label' => 'Application', 'href' => "/admin/registrations/{$related->id}"],
            $related instanceof MailThread => ['label' => 'Inbox conversation', 'href' => "/admin/inbox/{$related->id}"],
            default => null,
        };
    }
}
