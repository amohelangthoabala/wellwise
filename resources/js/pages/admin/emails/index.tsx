import { Head, Link } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { ConfirmAction } from '@/components/admin/confirm-action';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { date } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type EmailRow = {
    id: number;
    recipient: string;
    subject: string;
    kind: string;
    status: string;
    statusLabel: string;
    attempts: number;
    error: string | null;
    canResend: boolean;
    related: { label: string; href: string } | null;
    at: string | null;
};

const columns: Column<EmailRow>[] = [
    {
        key: 'created_at',
        label: 'When',
        sortable: true,
        render: (e) => (
            <span className="whitespace-nowrap text-muted-foreground">
                {date(e.at)}
            </span>
        ),
    },
    {
        key: 'recipient',
        label: 'To',
        sortable: true,
        render: (e) => e.recipient,
    },
    {
        key: 'subject',
        label: 'Email',
        render: (e) => (
            <span className="block max-w-md min-w-64">
                <span className="block">{e.subject}</span>
                <span className="block text-xs font-normal text-muted-foreground">
                    {e.kind}
                    {e.related && (
                        <>
                            {' · '}
                            <Link
                                href={e.related.href}
                                className="underline underline-offset-2"
                            >
                                {e.related.label}
                            </Link>
                        </>
                    )}
                </span>
                {e.error && (
                    <span className="mt-1 block text-xs font-normal break-words text-red-700 dark:text-red-400">
                        {e.error}
                    </span>
                )}
            </span>
        ),
    },
    {
        key: 'status',
        label: 'Status',
        render: (e) => (
            <span className="flex flex-wrap items-center gap-2">
                <StatusBadge status={e.status} label={e.statusLabel} />
                {e.attempts > 1 && (
                    <span className="text-xs text-muted-foreground">
                        {e.attempts} tries
                    </span>
                )}
                {e.canResend && (
                    <ConfirmAction
                        action={`/admin/emails/${e.id}/resend`}
                        label="Send again"
                        variant="outline"
                        title="Send this email again?"
                        description={`“${e.subject}” goes to ${e.recipient} exactly as it was first written. Check the reason it failed first, in case the address is wrong.`}
                        confirmLabel="Send again"
                    />
                )}
            </span>
        ),
    },
];

export default function EmailsIndex({
    emails,
    query,
    counts,
    statuses,
    kinds,
}: {
    emails: Paginated<EmailRow>;
    query: TableQuery;
    counts: { failed: number; bounced: number; queued: number };
    statuses: Option[];
    kinds: Option[];
}) {
    return (
        <>
            <Head title="Emails" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Emails"
                    description="Every email the website has sent to customers and to you, newest first."
                />
                {counts.failed > 0 && query.status !== 'failed' && (
                    <Alert variant="destructive">
                        <AlertTriangle />
                        <AlertDescription>
                            <span>
                                {counts.failed}{' '}
                                {counts.failed === 1
                                    ? 'email has'
                                    : 'emails have'}{' '}
                                failed to send.{' '}
                                <Link
                                    href="/admin/emails?status=failed"
                                    className="font-medium underline underline-offset-2"
                                >
                                    Show them
                                </Link>
                            </span>
                        </AlertDescription>
                    </Alert>
                )}
                {counts.bounced > 0 && query.status !== 'bounced' && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            <span>
                                {counts.bounced}{' '}
                                {counts.bounced === 1
                                    ? 'email was'
                                    : 'emails were'}{' '}
                                refused by the receiving address in the last 30
                                days, usually because it is mistyped.{' '}
                                <Link
                                    href="/admin/emails?status=bounced"
                                    className="font-medium underline underline-offset-2"
                                >
                                    Show them
                                </Link>
                            </span>
                        </AlertDescription>
                    </Alert>
                )}
                {counts.queued > 0 && (
                    <Alert>
                        <AlertTriangle />
                        <AlertDescription>
                            {counts.queued}{' '}
                            {counts.queued === 1 ? 'email has' : 'emails have'}{' '}
                            been waiting more than 15 minutes. The server's
                            scheduled task may not be running; ask your
                            developer to check it.
                        </AlertDescription>
                    </Alert>
                )}
                <DataTable
                    rows={emails}
                    columns={columns}
                    query={query}
                    filters={[
                        { name: 'status', label: 'Status', options: statuses },
                        { name: 'kind', label: 'Type', options: kinds },
                    ]}
                    rowKey={(e) => e.id}
                    searchPlaceholder="Email address or subject"
                    empty="No emails match."
                />
            </div>
        </>
    );
}

EmailsIndex.layout = {
    breadcrumbs: [{ title: 'Emails', href: '/admin/emails' }],
};
