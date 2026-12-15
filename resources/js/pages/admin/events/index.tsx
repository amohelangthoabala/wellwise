import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { Column } from '@/components/admin/data-table';
import { DataTable } from '@/components/admin/data-table';
import { StatusBadge } from '@/components/admin/status-badge';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { date, money } from '@/lib/admin';
import type { Option, Paginated, TableQuery } from '@/types/admin';

type EventRow = {
    id: number;
    title: string;
    startsAt: string | null;
    where: string | null;
    fee: number;
    capacity: number | null;
    applied: number;
    approved: number;
    waitlisted: number;
    status: string;
    statusLabel: string;
};

const columns: Column<EventRow>[] = [
    {
        key: 'title',
        label: 'Event',
        sortable: true,
        render: (e) => (
            <span>
                <span className="block">{e.title}</span>
                <span className="block text-xs font-normal text-muted-foreground">
                    {e.where ?? 'Venue not set'}
                </span>
            </span>
        ),
    },
    {
        key: 'starts_at',
        label: 'Date',
        sortable: true,
        render: (e) =>
            e.startsAt ? (
                date(e.startsAt)
            ) : (
                <span className="text-muted-foreground">Not set</span>
            ),
    },
    {
        key: 'fee',
        label: 'Fee',
        align: 'right',
        render: (e) => (
            <span className="whitespace-nowrap">
                {e.fee > 0 ? money('ZAR', e.fee) : 'Free'}
            </span>
        ),
    },
    {
        key: 'places',
        label: 'Places taken',
        align: 'right',
        render: (e) =>
            e.capacity === null
                ? `${e.approved}`
                : `${e.approved} / ${e.capacity}`,
    },
    {
        key: 'review',
        label: 'To review',
        align: 'right',
        render: (e) => (
            <Link
                href={`/admin/events/${e.id}/registrations`}
                className={
                    e.applied > 0
                        ? 'font-medium text-sky-700 underline-offset-4 hover:underline dark:text-sky-400'
                        : 'text-muted-foreground'
                }
            >
                {e.applied}
                {e.waitlisted > 0 && ` · ${e.waitlisted} waiting`}
            </Link>
        ),
    },
    {
        key: 'status',
        label: 'Status',
        render: (e) => <StatusBadge status={e.status} label={e.statusLabel} />,
    },
];

export default function EventsIndex({
    events,
    query,
    statuses,
}: {
    events: Paginated<EventRow>;
    query: TableQuery;
    statuses: Option[];
}) {
    return (
        <>
            <Head title="Events" />
            <div className="flex flex-1 flex-col gap-4 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title="Events"
                        description="Workshops and programmes, and the people applying for them."
                    />
                    <Button asChild>
                        <Link href="/admin/events/create">
                            <Plus /> New event
                        </Link>
                    </Button>
                </div>
                <DataTable
                    rows={events}
                    columns={columns}
                    query={query}
                    filters={[
                        { name: 'status', label: 'Status', options: statuses },
                        {
                            name: 'when',
                            label: 'When',
                            options: [
                                { value: 'upcoming', label: 'Upcoming' },
                                { value: 'past', label: 'Past' },
                            ],
                        },
                    ]}
                    rowKey={(e) => e.id}
                    rowHref={(e) => `/admin/events/${e.id}/edit`}
                    searchPlaceholder="Event title"
                    empty="No events match."
                />
            </div>
        </>
    );
}

EventsIndex.layout = {
    breadcrumbs: [{ title: 'Events', href: '/admin/events' }],
};
