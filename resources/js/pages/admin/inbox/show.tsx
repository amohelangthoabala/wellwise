import { Form, Head, Link, router } from '@inertiajs/react';
import {
    Archive,
    ArrowLeft,
    Inbox,
    MailWarning,
    Paperclip,
    ShieldAlert,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import { selectClass } from '@/components/admin/data-table';
import {
    AttachmentsField,
    BodyField,
    CcField,
    FromField,
} from '@/components/admin/mail-fields';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { date, fileSize } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { Option } from '@/types/admin';

type Message = {
    id: number;
    incoming: boolean;
    from: string;
    fromEmail: string;
    to: string[];
    cc: string[];
    subject: string;
    text: string;
    html: string | null;
    by: string | null;
    status: string | null;
    statusLabel: string | null;
    error: string | null;
    suspicious: boolean;
    attachments: { id: number; name: string; size: number; url: string }[];
    at: string | null;
};

type Thread = {
    id: number;
    subject: string;
    contact: string;
    contactEmail: string;
    mailbox: string;
    folder: 'inbox' | 'archived' | 'spam';
    assignedTo: number | null;
    related: { label: string; href: string } | null;
    messages: Message[];
};

/**
 * Shows a received HTML email in a locked frame: no scripts, no forms, no styles leaking
 * into the admin. Links open in a new tab.
 */
function EmailHtml({ html }: { html: string }) {
    const frame = useRef<HTMLIFrameElement>(null);
    const [height, setHeight] = useState(160);
    const doc = `<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data: cid: https: http:; style-src 'unsafe-inline'; font-src data: https:"><base target="_blank"><style>html,body{margin:0;padding:0;background:#fff;color:#222;font:14px/1.5 system-ui,-apple-system,Segoe UI,Arial,sans-serif;overflow-wrap:anywhere}img{max-width:100%;height:auto}table{max-width:100%}</style></head><body>${html}</body></html>`;

    const fit = () => {
        const body = frame.current?.contentDocument?.documentElement;

        if (body) {
            setHeight(Math.min(body.scrollHeight + 8, 4000));
        }
    };

    return (
        <iframe
            ref={frame}
            title="Email"
            sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
            srcDoc={doc}
            onLoad={() => {
                fit();
                // Pictures can load after the frame, changing its height.
                window.setTimeout(fit, 600);
            }}
            style={{ height }}
            className="w-full rounded-md border bg-white"
        />
    );
}

function MessageCard({
    message,
    open,
    onToggle,
}: {
    message: Message;
    open: boolean;
    onToggle: () => void;
}) {
    return (
        <Card
            className={cn(
                'gap-3 py-4',
                !message.incoming && 'border-sky-200 dark:border-sky-900',
            )}
        >
            <button
                type="button"
                onClick={onToggle}
                aria-expanded={open}
                className="grid grid-cols-[1fr_auto] gap-x-3 px-4 text-left text-sm"
            >
                <span className="min-w-0 truncate font-medium">
                    {message.incoming
                        ? message.from
                        : `${message.by ?? 'WellWise'} (from ${message.fromEmail})`}
                </span>
                <span className="text-xs whitespace-nowrap text-muted-foreground">
                    {date(message.at)}
                </span>
                <span className="col-span-2 min-w-0 truncate text-xs text-muted-foreground">
                    {open
                        ? `${message.incoming ? message.fromEmail + ' · ' : ''}To ${message.to.join(', ')}${message.cc.length ? ` · Cc ${message.cc.join(', ')}` : ''}`
                        : message.text.slice(0, 160)}
                </span>
            </button>
            {open && (
                <CardContent className="grid gap-3 px-4">
                    {message.suspicious && (
                        <p className="flex items-center gap-2 rounded-md bg-amber-50 p-2 text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            <ShieldAlert className="size-4 shrink-0" />
                            This email failed the sender's domain check, so it
                            may not really be from {message.fromEmail}. Don't
                            open files or links you didn't expect.
                        </p>
                    )}
                    {message.html ? (
                        <EmailHtml html={message.html} />
                    ) : (
                        <p className="text-sm whitespace-pre-line">
                            {message.text}
                        </p>
                    )}
                    {message.attachments.length > 0 && (
                        <ul className="flex flex-wrap gap-2">
                            {message.attachments.map((a) => (
                                <li key={a.id}>
                                    <a
                                        href={a.url}
                                        className="flex items-center gap-1.5 rounded-md border px-2 py-1 text-sm hover:bg-muted"
                                    >
                                        <Paperclip className="size-3.5" />
                                        <span className="max-w-56 truncate">
                                            {a.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {fileSize(a.size)}
                                        </span>
                                    </a>
                                </li>
                            ))}
                        </ul>
                    )}
                    {!message.incoming && message.status && (
                        <div className="flex flex-wrap items-center gap-2 text-xs">
                            <StatusBadge
                                status={message.status}
                                label={message.statusLabel ?? message.status}
                            />
                            {message.error && (
                                <span className="text-red-600 dark:text-red-400">
                                    {message.error}
                                </span>
                            )}
                        </div>
                    )}
                </CardContent>
            )}
        </Card>
    );
}

function Reply({
    thread,
    mailboxes,
    replyFrom,
    maxAttachmentMb,
}: {
    thread: Thread;
    mailboxes: string[];
    replyFrom: string;
    maxAttachmentMb: number;
}) {
    const [sent, setSent] = useState(0);

    return (
        <Card>
            <CardHeader>
                <CardTitle>Reply to {thread.contact}</CardTitle>
            </CardHeader>
            <CardContent>
                <Form
                    key={sent}
                    action={`/admin/inbox/${thread.id}/reply`}
                    method="post"
                    options={{ preserveScroll: true }}
                    onSuccess={() => setSent((n) => n + 1)}
                    className="grid gap-3"
                >
                    {({ errors, processing }) => (
                        <>
                            <p className="text-sm text-muted-foreground">
                                To {thread.contactEmail}. The last message is
                                quoted below your reply.
                            </p>
                            <FromField
                                mailboxes={mailboxes}
                                defaultValue={replyFrom}
                                error={errors.from}
                            />
                            <CcField error={errors.cc} />
                            <BodyField error={errors.body} />
                            <AttachmentsField
                                maxMb={maxAttachmentMb}
                                errors={errors}
                            />
                            <div>
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Sending…' : 'Send reply'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </CardContent>
        </Card>
    );
}

export default function InboxShow({
    thread,
    mailboxes,
    replyFrom,
    staff,
    maxAttachmentMb,
}: {
    thread: Thread;
    mailboxes: string[];
    replyFrom: string;
    staff: Option[];
    maxAttachmentMb: number;
}) {
    const last = thread.messages.length - 1;
    // The newest message, and any the shop has not answered since, start open.
    const lastOurs = thread.messages.findLastIndex((m) => !m.incoming);
    const [open, setOpen] = useState<Set<number>>(
        () =>
            new Set(
                thread.messages
                    .filter(
                        (m, i) => i === last || (m.incoming && i > lastOurs),
                    )
                    .map((m) => m.id),
            ),
    );
    const toggle = (id: number) =>
        setOpen((current) => {
            const next = new Set(current);

            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }

            return next;
        });
    const move = (folder: Thread['folder']) =>
        router.patch(`/admin/inbox/${thread.id}`, { folder });

    return (
        <>
            <Head title={thread.subject} />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-center gap-2">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={
                                thread.folder === 'inbox'
                                    ? '/admin/inbox'
                                    : `/admin/inbox?view=${thread.folder}`
                            }
                            aria-label="Back to the inbox"
                        >
                            <ArrowLeft />
                        </Link>
                    </Button>
                    <h1 className="min-w-0 flex-1 basis-56 text-xl font-semibold break-words">
                        {thread.subject}
                    </h1>
                    <div className="flex flex-wrap gap-2">
                        {thread.folder === 'inbox' ? (
                            <>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => move('archived')}
                                >
                                    <Archive />
                                    Archive
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        router.patch(
                                            `/admin/inbox/${thread.id}`,
                                            { unread: true },
                                        )
                                    }
                                >
                                    Mark unread
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => move('spam')}
                                >
                                    <MailWarning />
                                    Spam
                                </Button>
                            </>
                        ) : (
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => move('inbox')}
                            >
                                <Inbox />
                                {thread.folder === 'spam'
                                    ? 'Not spam'
                                    : 'Move to inbox'}
                            </Button>
                        )}
                        {thread.folder === 'spam' && (
                            <ConfirmAction
                                action={`/admin/inbox/${thread.id}`}
                                method="delete"
                                label="Delete"
                                destructive
                                title="Delete this conversation?"
                                description={`Every email in it, and its files, are removed for good. New emails from ${thread.contactEmail} still go to spam.`}
                                confirmLabel="Delete"
                            />
                        )}
                    </div>
                </div>

                <div className="grid items-start gap-4 lg:grid-cols-[1fr_18rem]">
                    <div className="grid min-w-0 gap-3">
                        {thread.messages.map((m) => (
                            <MessageCard
                                key={m.id}
                                message={m}
                                open={open.has(m.id)}
                                onToggle={() => toggle(m.id)}
                            />
                        ))}
                        {thread.folder !== 'spam' && (
                            <Reply
                                thread={thread}
                                mailboxes={mailboxes}
                                replyFrom={replyFrom}
                                maxAttachmentMb={maxAttachmentMb}
                            />
                        )}
                    </div>

                    <Card>
                        <CardHeader>
                            <CardTitle>Details</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            <div>
                                <p className="text-muted-foreground">With</p>
                                <p className="break-words">
                                    {thread.contact !== thread.contactEmail &&
                                        `${thread.contact} · `}
                                    {thread.contactEmail}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground">Sent to</p>
                                <p className="break-words">{thread.mailbox}</p>
                            </div>
                            {thread.related && (
                                <div>
                                    <p className="text-muted-foreground">
                                        About
                                    </p>
                                    <Link
                                        href={thread.related.href}
                                        className="underline underline-offset-2"
                                    >
                                        {thread.related.label}
                                    </Link>
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="assigned_to">Assigned to</Label>
                                <select
                                    id="assigned_to"
                                    defaultValue={
                                        thread.assignedTo
                                            ? String(thread.assignedTo)
                                            : ''
                                    }
                                    onChange={(e) =>
                                        router.patch(
                                            `/admin/inbox/${thread.id}`,
                                            {
                                                assigned_to:
                                                    e.target.value || null,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                    className={selectClass}
                                >
                                    <option value="">Nobody</option>
                                    {staff.map((s) => (
                                        <option key={s.value} value={s.value}>
                                            {s.label}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

InboxShow.layout = {
    breadcrumbs: [{ title: 'Inbox', href: '/admin/inbox' }],
};
