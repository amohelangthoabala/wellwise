import { Head, Link, router } from '@inertiajs/react';
import { AlertTriangle, PenSquare, Search } from 'lucide-react';
import { useState } from 'react';
import { selectClass } from '@/components/admin/data-table';
import { PushToggle } from '@/components/admin/push-toggle';
import { ViewTabs } from '@/components/admin/view-tabs';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { shortDate } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { Option, Paginated } from '@/types/admin';

type ThreadRow = {
    id: number;
    contact: string;
    contactEmail: string;
    subject: string;
    snippet: string | null;
    unread: boolean;
    count: number;
    mailbox: string;
    folder: string;
    lastFromUs: boolean;
    assignee: string | null;
    related: { label: string; href: string } | null;
    at: string | null;
};

type Query = { view: string; search: string; mailbox: string };

export default function InboxIndex({
    threads,
    query,
    views,
    mailboxes,
    receiving,
}: {
    threads: Paginated<ThreadRow>;
    query: Query;
    views: (Option & { count: number | null })[];
    mailboxes: string[];
    receiving: boolean;
}) {
    const [search, setSearch] = useState(query.search);
    const go = (next: Partial<Query>) =>
        router.get(
            '/admin/inbox',
            Object.fromEntries(
                Object.entries({ ...query, ...next }).filter(
                    ([key, value]) =>
                        value !== '' && !(key === 'view' && value === 'inbox'),
                ),
            ),
            { preserveState: true, preserveScroll: true },
        );

    return (
        <>
            <Head title="Inbox" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Inbox"
                        description={`Emails to ${mailboxes.length === 1 ? mailboxes[0] : 'the shop’s addresses'}, and your replies.`}
                    />
                    <Button asChild>
                        <Link href="/admin/inbox/new">
                            <PenSquare />
                            New email
                        </Link>
                    </Button>
                </div>

                <PushToggle />

                {!receiving && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            Receiving is not set up yet, so new emails will not
                            arrive here. Your developer needs to add the Resend
                            webhook secret to the server.
                        </AlertDescription>
                    </Alert>
                )}

                <ViewTabs
                    label="Folders"
                    views={views}
                    current={query.view}
                    href={(view) =>
                        view === 'inbox'
                            ? '/admin/inbox'
                            : `/admin/inbox?view=${view}`
                    }
                />

                <div className="flex flex-wrap gap-2">
                    <form
                        className="relative w-full max-w-sm"
                        onSubmit={(e) => {
                            e.preventDefault();
                            go({ search });
                        }}
                    >
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                        <Input
                            type="search"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Name, email address or subject"
                            className="pl-8"
                            aria-label="Search the inbox"
                        />
                    </form>
                    {mailboxes.length > 1 && (
                        <select
                            aria-label="Address"
                            value={query.mailbox}
                            onChange={(e) => go({ mailbox: e.target.value })}
                            className={cn(selectClass, 'w-auto')}
                        >
                            <option value="">All addresses</option>
                            {mailboxes.map((m) => (
                                <option key={m}>{m}</option>
                            ))}
                        </select>
                    )}
                </div>

                {threads.data.length === 0 ? (
                    <p className="rounded-lg border p-8 text-center text-sm text-muted-foreground">
                        {query.search
                            ? 'No conversations match.'
                            : query.view === 'spam'
                              ? 'No spam.'
                              : 'Nothing here.'}
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {threads.data.map((t) => (
                            <li key={t.id}>
                                <Link
                                    href={`/admin/inbox/${t.id}`}
                                    className={cn(
                                        'grid grid-cols-[1fr_auto] gap-x-3 gap-y-0.5 px-4 py-3 text-sm hover:bg-muted/50',
                                        t.unread &&
                                            'bg-sky-50/60 dark:bg-sky-950/20',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'flex min-w-0 items-center gap-2',
                                            t.unread && 'font-semibold',
                                        )}
                                    >
                                        {t.unread && (
                                            <span
                                                className="size-2 shrink-0 rounded-full bg-sky-600"
                                                aria-label="Unread"
                                            />
                                        )}
                                        <span className="truncate">
                                            {t.contact}
                                        </span>
                                        {t.count > 1 && (
                                            <span className="text-xs font-normal text-muted-foreground">
                                                {t.count}
                                            </span>
                                        )}
                                    </span>
                                    <span
                                        className={cn(
                                            'text-xs whitespace-nowrap',
                                            t.unread
                                                ? 'font-semibold'
                                                : 'text-muted-foreground',
                                        )}
                                    >
                                        {shortDate(t.at)}
                                    </span>
                                    <span className="col-span-2 min-w-0 truncate">
                                        <span
                                            className={
                                                t.unread ? 'font-semibold' : ''
                                            }
                                        >
                                            {t.subject}
                                        </span>
                                        {t.snippet && (
                                            <span className="text-muted-foreground">
                                                {' — '}
                                                {t.lastFromUs && 'You: '}
                                                {t.snippet}
                                            </span>
                                        )}
                                    </span>
                                    {(t.related ||
                                        t.assignee ||
                                        mailboxes.length > 1) && (
                                        <span className="col-span-2 flex flex-wrap gap-x-3 text-xs text-muted-foreground">
                                            {mailboxes.length > 1 && (
                                                <span>To {t.mailbox}</span>
                                            )}
                                            {t.related && (
                                                <span>{t.related.label}</span>
                                            )}
                                            {t.assignee && (
                                                <span>{t.assignee}</span>
                                            )}
                                        </span>
                                    )}
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                {threads.last_page > 1 && (
                    <div className="flex items-center justify-between text-sm text-muted-foreground">
                        <span>
                            {threads.from}–{threads.to} of {threads.total}
                        </span>
                        <div className="flex gap-2">
                            {threads.prev_page_url && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={threads.prev_page_url}>
                                        Newer
                                    </Link>
                                </Button>
                            )}
                            {threads.next_page_url && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={threads.next_page_url}>
                                        Older
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

InboxIndex.layout = {
    breadcrumbs: [{ title: 'Inbox', href: '/admin/inbox' }],
};
