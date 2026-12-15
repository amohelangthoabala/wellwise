<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailStatus;
use App\Enums\MailDirection;
use App\Enums\MailFolder;
use App\Models\Enquiry;
use App\Models\EventRegistration;
use App\Models\MailAttachment;
use App\Models\MailMessage;
use App\Models\MailThread;
use App\Models\Order;
use App\Models\User;
use App\Support\Inbox\Inbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The shop's email inbox: conversations received through Resend, and replies and new emails from staff. */
class InboxController extends AdminController
{
    private const VIEWS = ['inbox' => 'Inbox', 'unread' => 'Unread', 'mine' => 'Assigned to me', 'archived' => 'Archived', 'spam' => 'Spam'];

    public function index(Request $request): Response
    {
        $view = array_key_exists((string) $request->query('view'), self::VIEWS) ? (string) $request->query('view') : 'inbox';
        $search = trim((string) $request->query('search'));
        $mailbox = (string) $request->query('mailbox');
        $user = $request->user();

        $query = MailThread::query()->with(['assignee', 'related'])->orderByDesc('last_message_at')->orderByDesc('id');
        $this->applyView($query, $view, $user);
        $query->when($mailbox !== '', fn (Builder $q) => $q->where('mailbox', $mailbox));
        $query->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
            ->where('contact_email', 'like', "%{$search}%")
            ->orWhere('contact_name', 'like', "%{$search}%")
            ->orWhere('subject', 'like', "%{$search}%")
            ->orWhere('snippet', 'like', "%{$search}%")));

        $lastOut = MailMessage::query()->select('direction')->whereColumn('mail_thread_id', 'mail_threads.id')->latest('sent_at')->latest('id')->limit(1);
        $query->addSelect(['mail_threads.*', 'last_direction' => $lastOut]);

        return Inertia::render('admin/inbox/index', [
            'threads' => $query->paginate(30)->withQueryString()->through(fn (MailThread $t) => [
                'id' => $t->id,
                'contact' => $t->contact_name ?: $t->contact_email,
                'contactEmail' => $t->contact_email,
                'subject' => $t->subject,
                'snippet' => $t->snippet,
                'unread' => $t->is_unread,
                'count' => $t->message_count,
                'mailbox' => $t->mailbox,
                'folder' => $t->folder->value,
                'lastFromUs' => $t->getAttribute('last_direction') === MailDirection::Out->value,
                'assignee' => $t->assignee?->name,
                'related' => $this->related($t->related),
                'at' => $t->last_message_at?->toIso8601String(),
            ]),
            'query' => ['view' => $view, 'search' => $search, 'mailbox' => $mailbox],
            'views' => collect(self::VIEWS)->map(fn (string $label, string $value) => [
                'value' => $value,
                'label' => $label,
                'count' => match ($value) {
                    'inbox', 'unread' => MailThread::query()->where('folder', MailFolder::Inbox)->where('is_unread', true)->count() ?: null,
                    'mine' => MailThread::query()->where('folder', MailFolder::Inbox)->where('assigned_to', $user?->id)->count() ?: null,
                    default => null,
                },
            ])->values()->all(),
            'mailboxes' => Inbox::mailboxes(),
            'receiving' => filled(config('services.resend.webhook_secret')),
        ]);
    }

    public function show(MailThread $thread): Response
    {
        if ($thread->is_unread) {
            $thread->update(['is_unread' => false]);
        }

        $thread->load(['messages.attachments', 'messages.sender', 'messages.emailLog', 'related']);
        $mailboxes = Inbox::mailboxes();

        return Inertia::render('admin/inbox/show', [
            'thread' => [
                'id' => $thread->id,
                'subject' => $thread->subject,
                'contact' => $thread->contact_name ?: $thread->contact_email,
                'contactEmail' => $thread->contact_email,
                'mailbox' => $thread->mailbox,
                'folder' => $thread->folder->value,
                'assignedTo' => $thread->assigned_to,
                'related' => $this->related($thread->related),
                'messages' => $thread->messages->sortBy([['sent_at', 'asc'], ['id', 'asc']])->values()->map(fn (MailMessage $m) => [
                    'id' => $m->id,
                    'incoming' => $m->direction === MailDirection::In,
                    'from' => $m->from_name ?: $m->from_email,
                    'fromEmail' => $m->from_email,
                    'to' => $m->to,
                    'cc' => $m->cc ?? [],
                    'subject' => $m->subject,
                    'text' => $m->plainText(),
                    // Staff replies are shown as the text they typed; received HTML is shown in a locked frame.
                    'html' => $m->direction === MailDirection::In ? $m->html : null,
                    'by' => $m->sender?->name,
                    'status' => $m->emailLog?->status->value,
                    'statusLabel' => $m->emailLog?->status->label(),
                    'error' => $m->emailLog !== null && in_array($m->emailLog->status, [EmailStatus::Failed, EmailStatus::Bounced, EmailStatus::Complained], true)
                        ? $m->emailLog->last_error
                        : null,
                    'suspicious' => ($m->authentication['dmarc'] ?? null) === 'fail',
                    'attachments' => $m->attachments->map(fn (MailAttachment $a) => [
                        'id' => $a->id,
                        'name' => $a->filename,
                        'size' => $a->size,
                        'url' => route('admin.inbox.attachment', $a, false),
                    ])->all(),
                    'at' => $m->sent_at?->toIso8601String(),
                ])->all(),
            ],
            'mailboxes' => $mailboxes,
            'replyFrom' => in_array($thread->mailbox, $mailboxes, true) ? $thread->mailbox : ($mailboxes[0] ?? ''),
            'staff' => $this->staff(),
            'maxAttachmentMb' => $this->maxAttachmentKb() / 1024,
        ]);
    }

    public function create(Request $request): Response
    {
        $mailboxes = Inbox::mailboxes();

        return Inertia::render('admin/inbox/create', [
            'mailboxes' => $mailboxes,
            'to' => filter_var($request->query('to'), FILTER_VALIDATE_EMAIL) ?: '',
            'maxAttachmentMb' => $this->maxAttachmentKb() / 1024,
        ]);
    }

    public function store(Request $request, Inbox $inbox): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', Rule::in(Inbox::mailboxes())],
            'to' => ['required', 'email', 'max:250'],
            'subject' => ['required', 'string', 'max:200'],
            ...$this->messageRules(),
        ]);

        $thread = $inbox->compose($this->user($request), $data['from'], $data['to'], $this->cc($request), trim($data['subject']), trim($data['body']), $this->files($request));

        $this->toast("Email sent to {$data['to']}.");

        return to_route('admin.inbox.show', $thread);
    }

    public function reply(Request $request, MailThread $thread, Inbox $inbox): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', Rule::in(Inbox::mailboxes())],
            ...$this->messageRules(),
        ]);

        $inbox->reply($thread, $this->user($request), $data['from'], $this->cc($request), trim($data['body']), $this->files($request));

        $this->toast("Reply sent to {$thread->contact_email}.");

        return back();
    }

    public function update(Request $request, MailThread $thread): RedirectResponse
    {
        $data = $request->validate([
            'folder' => ['sometimes', Rule::enum(MailFolder::class)],
            'assigned_to' => ['sometimes', 'nullable', Rule::exists('users', 'id')->whereNotNull('role')],
            'unread' => ['sometimes', 'boolean'],
        ]);

        $folder = MailFolder::tryFrom((string) ($data['folder'] ?? ''));
        $changes = [];

        if ($folder !== null) {
            $changes['folder'] = $folder;
        }

        if (array_key_exists('unread', $data)) {
            $changes['is_unread'] = $request->boolean('unread');
        }

        if (array_key_exists('assigned_to', $data)) {
            $changes['assigned_to'] = $data['assigned_to'];
        }

        $thread->update($changes);

        $this->toast(match (true) {
            $folder === MailFolder::Archived => 'Conversation archived.',
            $folder === MailFolder::Spam => "Moved to spam. New emails from {$thread->contact_email} go there too.",
            $folder === MailFolder::Inbox => 'Moved to the inbox.',
            $request->boolean('unread') => 'Marked as unread.',
            default => 'Saved.',
        });

        // Archiving, spam and "unread" are done with the conversation, so go back to the list.
        return $folder !== null || $request->boolean('unread') ? to_route('admin.inbox.index') : back();
    }

    public function destroy(MailThread $thread): RedirectResponse
    {
        $paths = MailAttachment::query()->whereIn('mail_message_id', $thread->messages()->select('id'))->pluck('path')->all();
        $thread->delete();
        Storage::disk('local')->delete($paths);

        $this->toast('Conversation deleted.');

        return to_route('admin.inbox.index', ['view' => 'spam']);
    }

    /** Always a download, never shown in the browser, so a file someone sent cannot run as a page here. */
    public function attachment(MailAttachment $attachment): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->filename);
    }

    /** @return array<string, mixed> */
    private function messageRules(): array
    {
        return [
            'cc' => ['nullable', 'string', 'max:1000'],
            'body' => ['required', 'string', 'max:20000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'max:'.$this->maxAttachmentKb()],
        ];
    }

    /**
     * Copy addresses, typed separated by commas or spaces.
     *
     * @return list<string>
     */
    private function cc(Request $request): array
    {
        $addresses = array_values(array_unique(array_filter(array_map(
            fn (string $a) => Str::lower(trim($a)),
            preg_split('/[\s,;]+/', (string) $request->input('cc')) ?: [],
        ))));

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_EMAIL) === false) {
                throw ValidationException::withMessages(['cc' => "“{$address}” is not an email address."]);
            }
        }

        if (count($addresses) > 10) {
            throw ValidationException::withMessages(['cc' => 'Copy at most 10 people.']);
        }

        return $addresses;
    }

    /** @return list<UploadedFile> */
    private function files(Request $request): array
    {
        $files = $request->file('attachments');

        return is_array($files) ? array_values($files) : [];
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function maxAttachmentKb(): int
    {
        $kb = config('inbox.max_attachment_kb');

        return is_int($kb) ? $kb : 10240;
    }

    /** @param  Builder<MailThread>  $query */
    private function applyView(Builder $query, string $view, ?User $user): void
    {
        match ($view) {
            'unread' => $query->where('folder', MailFolder::Inbox)->where('is_unread', true),
            'mine' => $query->where('folder', MailFolder::Inbox)->where('assigned_to', $user?->id),
            'archived' => $query->where('folder', MailFolder::Archived),
            'spam' => $query->where('folder', MailFolder::Spam),
            default => $query->where('folder', MailFolder::Inbox),
        };
    }

    /** @return list<array{value: string, label: string}> */
    private function staff(): array
    {
        return array_values(User::query()->whereNotNull('role')->orderBy('name')->get()
            ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name])->all());
    }

    /** @return array{label: string, href: string}|null */
    private function related(?Model $related): ?array
    {
        return match (true) {
            $related instanceof Order => ['label' => "Order {$related->number}", 'href' => "/admin/orders/{$related->number}"],
            $related instanceof Enquiry => ['label' => 'Enquiry', 'href' => "/admin/enquiries/{$related->id}"],
            $related instanceof EventRegistration => ['label' => 'Application', 'href' => "/admin/registrations/{$related->id}"],
            default => null,
        };
    }
}
